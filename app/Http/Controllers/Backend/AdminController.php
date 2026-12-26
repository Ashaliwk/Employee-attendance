<?php
namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Validation\{Rule, ValidationException};

class AdminController extends Controller
{
    public function dashboard(Request $r)
    {
        $r->validate(['day'=>'nullable|date_format:Y-m-d|before_or_equal:today']);
        $day=$r->day ?: today()->toDateString();
        $date=Carbon::parse($day);
        $month=[$date->copy()->startOfMonth()->toDateString(),$date->copy()->endOfMonth()->toDateString()];
        $users=User::orderBy('name')->get()->keyBy('id');
        $marks=DB::table('attendance')->where('day',$day)->get()->keyBy('user_id');
        $roster=$users->filter(fn($u)=>$u->active || $marks->has($u->id));
        $tasks=DB::table('tasks')->where('day',$day)->get()
            ->sortBy(fn($t)=>[$t->start_time ?? '99:99',$t->end_time ?? '99:99',-$t->id])->values();
        $complete=$tasks->where('status','Completed')->count();
        $reports=DB::table('reports')->whereBetween('day',$month)->get();
        $messages=DB::table('messages')->orderByDesc('id')->limit(5)->get();
        $pending=DB::table('messages')->where('status','Pending')->count();
        $deadline=DB::table('settings')->value('deadline');
        $me=$r->user();
        $page='dashboard';

        return view('backend.dashboard',compact(
            'me','page','day','date','users','marks','roster','tasks','complete','reports','messages','pending','deadline'
        ));
    }

    public function messages(Request $r)
    {
        $r->validate(['person'=>'nullable|integer']);
        $users=User::orderBy('name')->get()->keyBy('id');
        $person=$r->integer('person');
        abort_if($person && !$users->has($person),404);
        $messages=DB::table('messages')
            ->when($person,fn($q)=>$q->where('user_id',$person))
            ->orderByDesc('id')
            ->get();
        $pending=DB::table('messages')->where('status','Pending')->count();
        $me=$r->user();
        $page='messages';

        return view('backend.messages',compact('me','page','person','users','messages','pending'));
    }

    public function tasks(Request $r)
    {
        $r->validate(['day'=>'nullable|date_format:Y-m-d','person'=>'nullable|integer']);
        $day=$r->day ?: today()->toDateString();
        $date=Carbon::parse($day);
        $users=User::orderBy('name')->get()->keyBy('id');
        $person=$r->integer('person');
        abort_if($person && !$users->has($person),404);
        $tasks=DB::table('tasks')
            ->where('day',$day)
            ->when($person,fn($q)=>$q->where('user_id',$person))
            ->get()
            ->sortBy(fn($t)=>[$t->start_time ?? '99:99',$t->end_time ?? '99:99',-$t->id])
            ->values();
        $complete=$tasks->where('status','Completed')->count();
        $pending=DB::table('messages')->where('status','Pending')->count();
        $me=$r->user();
        $page='tasks';

        return view('backend.tasks',compact('me','page','day','date','person','users','tasks','complete','pending'));
    }

    public function exportTasks(Request $r)
    {
        $r->validate(['day'=>'nullable|date_format:Y-m-d','person'=>'nullable|integer']);
        $day=$r->day ?: today()->toDateString();
        $person=$r->integer('person');
        $rows=DB::table('tasks as t')
            ->join('users as u','u.id','=','t.user_id')
            ->where('t.day',$day)
            ->when($person,fn($q)=>$q->where('t.user_id',$person))
            ->orderByRaw('COALESCE(t.start_time, "99:99") asc')
            ->orderBy('u.name')
            ->get(['t.day','u.name','u.department','t.start_time','t.end_time','t.status','t.title','t.attachment_name','t.updated_at']);

        return response()->streamDownload(function () use ($rows) {
            $fp=fopen('php://output','w');
            $safe=fn($v)=>preg_match('/^\s*[=+@-]/u',(string)$v)?"'".$v:$v;
            fputcsv($fp,['Date','Employee','Department','Start time','End time','Status','Description','Attachment','Updated at'],',','"','');
            foreach ($rows as $row) {
                $cells=[$row->day,$row->name,$row->department,$row->start_time,$row->end_time,$row->status,$row->title,$row->attachment_name,$row->updated_at];
                fputcsv($fp,array_map($safe,$cells),',','"','');
            }
            fclose($fp);
        },"GMET-tasks-$day.csv",['Content-Type'=>'text/csv']);
    }

    public function employees(Request $r)
    {
        $users=User::orderBy('name')->get()->keyBy('id');
        $edit=$users->get($r->integer('edit'));
        $me=$r->user();
        $self=$edit?->id===$me->id;
        $pending=DB::table('messages')->where('status','Pending')->count();
        $day=today()->toDateString();
        $page='employees';

        return view('backend.employees',compact('me','page','day','users','edit','self','pending'));
    }

    public function staff(Request $r)
    {
        $u=$r->filled('id') ? User::findOrFail($r->integer('id')) : new User();
        $r->merge(['email'=>strtolower((string)$r->email)]);
        $data=$r->validate(['name'=>'required|string|max:80','department'=>'required|string|max:80',
            'email'=>['required','email','max:200',Rule::unique('users')->ignore($u)],
            'password'=>($u->exists?'nullable':'required').'|string|min:12|max:72',
            'admin'=>'required|boolean','active'=>'required|boolean']);
        $self=$u->id===$r->user()->id;
        abort_if($self && (!$data['admin'] || !$data['active'] || !empty($data['password'])),403);
        if (empty($data['password'])) unset($data['password']);
        DB::transaction(function () use ($u,$data,$self) {
            $u->forceFill($data)->save();
            if (!$self) DB::table('sessions')->where('user_id',$u->id)->delete();
        });
        return redirect()->route('backend.employees')->with('ok','Staff access saved.');
    }

    public function settings(Request $r)
    {
        $data=$r->validate(['deadline'=>'required|date_format:H:i']);
        DB::table('settings')->where('id',1)->update($data);
        return back()->with('ok','Task deadline updated.');
    }

    public function mark(Request $r)
    {
        $data=$r->validate([
            'day'=>'required|date_format:Y-m-d|before_or_equal:today',
            'user_id'=>'required|integer|exists:users,id',
            'status'=>'required|in:Present,Late,Absent',
        ]);
        $data+=['arrival'=>null,'departure'=>null,'actor'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()];
        DB::transaction(function () use ($data) {
            DB::table('attendance')->upsert([$data],['user_id','day'],['actor','status','arrival','departure','updated_at']);
            DB::table('changes')->insert($data);
        });
        return back()->with('ok','Attendance saved and logged.');
    }

    public function review(Request $r,int $id)
    {
        $data=$r->validate(['status'=>'required|in:Approved,Declined,Acknowledged','reply'=>'nullable|string|max:1200']);
        $q=DB::table('messages')->where('id',$id);
        abort_unless($q->exists(),404);
        $q->update($data+['reviewer'=>$r->user()->id,'updated_at'=>now()]);
        return back()->with('ok','Response saved. Update attendance separately when required.');
    }

    public function export(Request $r)
    {
        $day=$r->validate(['day'=>'required|date_format:Y-m-d'])['day'];
        $rows=DB::table('users as u')->leftJoin('attendance as a',fn($j)=>$j->on('a.user_id','=','u.id')->where('a.day',$day))
            ->where(fn($q)=>$q->where('u.active',true)->orWhereNotNull('a.id'))->orderBy('u.name')
            ->get(['u.name','u.department','a.status']);
        return response()->streamDownload(function () use ($day,$rows) {
            $fp=fopen('php://output','w');
            fputcsv($fp,['Date','Name','Department','Status'],',','"','');
            foreach ($rows as $row) {
                $cells=[$day,$row->name,$row->department,$row->status??'Unmarked'];
                fputcsv($fp,array_map(fn($v)=>preg_match('/^\s*[=+@-]/u',(string)$v)?"'".$v:$v,$cells),',','"','');
            }
            fclose($fp);
        },"GMET-$day.csv",['Content-Type'=>'text/csv']);
    }

    public function task(Request $r)
    {
        $data=$r->validate([
            'user_id'=>'required|integer|exists:users,id',
            'day'=>'required|date_format:Y-m-d',
            'title'=>'required|string|max:800',
            'status'=>'required|in:Pending,In progress,Completed',
            'start_time'=>'nullable|date_format:H:i',
            'end_time'=>'nullable|date_format:H:i',
            'attachment'=>'nullable|file|max:10240|extensions:pdf,doc,docx,jpg,jpeg,png,gif,webp',
        ]);
        if ($r->filled('start_time') && $r->filled('end_time') && $data['end_time'] < $data['start_time']) {
            throw ValidationException::withMessages(['end_time'=>'End time must be after or equal to start time.']);
        }
        unset($data['attachment']);
        if ($r->hasFile('attachment')) {
            [$data['attachment_path'],$data['attachment_name']]=$this->storeVerifiedUpload(
                $r->file('attachment'),
                'tasks',
                ['pdf','doc','docx','jpg','jpeg','png','gif','webp'],
                'attachment'
            );
        }
        $now=now();
        $data['updated_at']=$now;
        if ($r->filled('id')) {
            $q=DB::table('tasks')->where('id',$r->integer('id'));
            $existing=$q->first();
            abort_unless($existing,404);
            if (!empty($data['attachment_path']) && $existing->attachment_path) {
                Storage::disk('local')->delete($existing->attachment_path);
            }
            $q->update($data);
        } else {
            DB::table('tasks')->insert($data+['created_at'=>$now]);
        }
        $target=match ($r->input('redirect_to')) {
            'dashboard'=>route('backend.dashboard',['day'=>$data['day']]),
            'frontend'=>route('tasks',['day'=>$data['day']]),
            default=>route('backend.tasks',['day'=>$data['day']]),
        };
        return redirect($target)->with('ok','Task saved.');
    }

    public function report(Request $r)
    {
        $report=$this->buildAttendanceReport($r);
        $me=$r->user();
        $page='report';
        $day=$report['to'];
        $date=Carbon::parse($day);
        $pending=DB::table('messages')->where('status','Pending')->count();

        return view('backend.report',compact('me','page','day','date','pending')+$report);
    }

    public function exportRange(Request $r)
    {
        $report=$this->buildAttendanceReport($r);
        $filename="GMET-attendance-{$report['from']}-to-{$report['to']}.csv";

        return response()->streamDownload(function () use ($report) {
            $fp=fopen('php://output','w');
            $safe=fn($v)=>preg_match('/^\s*[=+@-]/u',(string)$v)?"'".$v:$v;
            fputcsv($fp,['Employee','Department','Account','Present','Late','Absent','Marked days','Attendance %','Tasks completed','Total tasks'],',','"','');
            foreach ($report['summary'] as $row) {
                $cells=[
                    $row->name,
                    $row->department,
                    $row->active?'Active':'Inactive',
                    $row->present,
                    $row->late,
                    $row->absent,
                    $row->marked,
                    $row->rate!==null?$row->rate.'%':'—',
                    $row->tasks_completed,
                    $row->tasks_total,
                ];
                fputcsv($fp,array_map($safe,$cells),',','"','');
            }
            fclose($fp);
        },$filename,['Content-Type'=>'text/csv']);
    }

    private function buildAttendanceReport(Request $r): array
    {
        $r->validate([
            'from'=>'nullable|date_format:Y-m-d',
            'to'=>'nullable|date_format:Y-m-d',
            'department'=>'nullable|string|max:80',
        ]);
        $from=$r->input('from',today()->startOfMonth()->toDateString());
        $to=$r->input('to',today()->toDateString());
        if ($to < $from) {
            throw ValidationException::withMessages(['to'=>'End date must be on or after start date.']);
        }
        $department=trim((string)$r->input('department',''));

        $allUsers=User::orderBy('name')->get()->keyBy('id');
        $departments=$allUsers->pluck('department')->filter()->unique()->sort()->values();

        $attendanceRows=DB::table('attendance')
            ->whereBetween('day',[$from,$to])
            ->orderByDesc('day')
            ->orderBy('user_id')
            ->get();

        $taskRows=DB::table('tasks')
            ->whereBetween('day',[$from,$to])
            ->get(['user_id','status']);

        $staff=$allUsers->filter(function ($u) use ($department,$attendanceRows) {
            if ($department!=='' && $u->department!==$department) return false;
            return $u->active || $attendanceRows->contains('user_id',$u->id);
        })->values();

        $staffIds=$staff->pluck('id')->all();
        $attendanceByUser=$attendanceRows->groupBy('user_id');
        $tasksByUser=$taskRows->groupBy('user_id');

        $summary=$staff->map(function ($u) use ($attendanceByUser,$tasksByUser) {
            $rows=$attendanceByUser->get($u->id,collect());
            $present=$rows->where('status','Present')->count();
            $late=$rows->where('status','Late')->count();
            $absent=$rows->where('status','Absent')->count();
            $marked=$present+$late+$absent;
            $uTasks=$tasksByUser->get($u->id,collect());

            return (object)[
                'id'=>$u->id,
                'name'=>$u->name,
                'department'=>$u->department,
                'active'=>(bool)$u->active,
                'present'=>$present,
                'late'=>$late,
                'absent'=>$absent,
                'marked'=>$marked,
                'rate'=>$marked ? round(100*($present+$late)/$marked) : null,
                'tasks_total'=>$uTasks->count(),
                'tasks_completed'=>$uTasks->where('status','Completed')->count(),
            ];
        });

        $records=$attendanceRows
            ->filter(fn($row)=>in_array($row->user_id,$staffIds,true))
            ->sortBy([['day','desc'],fn($a,$b)=>strcmp($allUsers[$a->user_id]->name ?? '',$allUsers[$b->user_id]->name ?? '')])
            ->values();

        $totals=[
            'staff'=>$summary->count(),
            'present'=>$summary->sum('present'),
            'late'=>$summary->sum('late'),
            'absent'=>$summary->sum('absent'),
            'marked'=>$summary->sum('marked'),
        ];
        $totals['rate']=$totals['marked'] ? round(100*($totals['present']+$totals['late'])/$totals['marked']) : null;

        return compact('from','to','department','departments','allUsers','summary','records','totals');
    }
}
