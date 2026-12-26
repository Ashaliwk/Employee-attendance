<?php
namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Storage};
use Illuminate\Validation\ValidationException;

class OfficeController extends Controller
{
    public function login(Request $r)
    {
        $data=$r->validate(['email'=>'required|email','password'=>'required|string']);
        $data['email']=strtolower($data['email']);
        if (!Auth::attempt($data+['active'=>true])) {
            return back()->withErrors(['email'=>'Check your credentials or contact your administrator.'])->onlyInput('email');
        }
        $r->session()->regenerate();
        return redirect()->intended('/');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect('/login');
    }

    public function password(Request $r)
    {
        $r->validate(['current_password'=>'required|current_password','password'=>'required|string|min:12|max:72|confirmed']);
        $r->user()->update(['password'=>$r->password]);
        DB::table('sessions')->where('user_id',$r->user()->id)->delete();
        return $this->logout($r)->with('ok','Password updated. Please sign in again.');
    }

    public function index(Request $r)
    {
        $page=$r->route()->getName();
        $dayRule=$page==='tasks' ? 'nullable|date_format:Y-m-d' : 'nullable|date_format:Y-m-d|before_or_equal:today';
        $r->validate(['day'=>$dayRule,'person'=>'nullable|integer']);
        $me=$r->user();
        $admin=(bool)$me->admin;
        $day=$r->day ?: today()->toDateString();
        $date=\Carbon\Carbon::parse($day);
        $month=[$date->copy()->startOfMonth()->toDateString(),$date->copy()->endOfMonth()->toDateString()];
        $person=$admin ? $r->integer('person') : $me->id;
        $users=User::when(!$admin,fn($q)=>$q->whereKey($me->id))->orderBy('name')->get()->keyBy('id');
        abort_if($person && !$users->has($person),404);
        $records=fn($table)=>DB::table($table)->when($person,fn($q)=>$q->where('user_id',$person))->orderByDesc('id');
        $history=$records('attendance')->whereBetween('day',$month)->get();
        $marks=$history->where('day',$day)->keyBy('user_id');
        $roster=$users->filter(fn($u)=>(!$person||$u->id==$person) && ($u->active||$marks->has($u->id)));
        $changes=$admin && $page==='attendance' ? $records('changes')->where('day',$day)->get() : collect();
        $monthly=$records('tasks')->whereBetween('day',$month)->get();
        $tasks=$monthly->where('day',$day)->sortBy(fn($t)=>[$t->start_time ?? '99:99',$t->end_time ?? '99:99',-$t->id])->values();
        $reports=$records('reports')->whereBetween('day',$month)->get();
        $messages=$admin
            ? $records('messages')->get()
            : $records('messages')->whereNotNull('reviewer')->where('status','!=','Pending')->get();
        $pending=$admin ? $messages->where('status','Pending')->count() : 0;
        $deadline=DB::table('settings')->value('deadline');
        $open=now()->format('H:i') <= $deadline && $date->isToday();
        return view('frontend.office',compact('me','admin','page','day','date','person','users','history','marks','roster',
            'changes','monthly','tasks','reports','messages','pending','deadline','open'));
    }

    public function task(Request $r)
    {
        $data=$r->validate([
            'title'=>'required|string|max:800',
            'status'=>'required|in:Pending,In progress,Completed',
            'start_time'=>'nullable|date_format:H:i',
            'end_time'=>'nullable|date_format:H:i',
            'attachment'=>'nullable|file|max:10240|extensions:pdf,doc,docx,jpg,jpeg,png,gif,webp',
        ]);
        if ($r->filled('start_time') && $r->filled('end_time') && $data['end_time'] < $data['start_time']) {
            throw ValidationException::withMessages(['end_time'=>'End time must be after or equal to start time.']);
        }
        $now=now();
        if ($now->format('H:i') > DB::table('settings')->value('deadline')) {
            throw ValidationException::withMessages(['task'=>'The daily submission window has closed.']);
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
        $data['updated_at']=$now;
        $owner=['day'=>$now->toDateString(),'user_id'=>$r->user()->id];
        if ($r->filled('id')) {
            $q=DB::table('tasks')->where($owner)->where('id',$r->integer('id'));
            $existing=$q->first();
            abort_unless($existing,403);
            if (!empty($data['attachment_path']) && $existing->attachment_path) {
                Storage::disk('local')->delete($existing->attachment_path);
            }
            $q->update($data);
        } else {
            DB::table('tasks')->insert($data+$owner+['created_at'=>$now]);
        }
        return redirect('/tasks')->with('ok','Task saved.');
    }

    public function taskAttachment(Request $r,int $id)
    {
        $task=DB::table('tasks')->find($id);
        abort_unless($task && $task->attachment_path && ($r->user()->admin || $task->user_id==$r->user()->id),404);
        abort_unless(Storage::disk('local')->exists($task->attachment_path),404);
        $ext=strtolower(pathinfo($task->attachment_path,PATHINFO_EXTENSION));
        $name=$task->attachment_name ?: 'GMET-task-'.$id.'.'.$ext;
        $imageMimes=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif','webp'=>'image/webp'];
        if ($r->boolean('preview') && isset($imageMimes[$ext])) {
            return Storage::disk('local')->response($task->attachment_path,$name,[
                'Content-Type'=>$imageMimes[$ext],
                'X-Content-Type-Options'=>'nosniff',
            ]);
        }
        return Storage::disk('local')->download($task->attachment_path,$name,[
            'Content-Type'=>'application/octet-stream',
            'X-Content-Type-Options'=>'nosniff',
        ]);
    }

    public function message(Request $r)
    {
        $data=$r->validate(['day'=>'required|date_format:Y-m-d','category'=>'required|in:Leave request,Late arrival,General','body'=>'required|string|max:2500']);
        DB::table('messages')->insert($data+['user_id'=>$r->user()->id,'status'=>'Pending','created_at'=>now(),'updated_at'=>now()]);
        return redirect('/messages')->with('ok','Message sent to administrators.');
    }

    public function report(Request $r)
    {
        $r->validate(['day'=>'required|date_format:Y-m-d|before_or_equal:today',
            'file'=>'required|file|max:10240|extensions:pdf,doc,docx']);
        $week=\Carbon\Carbon::parse($r->day)->startOfWeek(1)->toDateString();
        [$path,$filename]=$this->storeVerifiedUpload($r->file('file'),'reports',['pdf','doc','docx'],'file');
        DB::table('reports')->insert(['user_id'=>$r->user()->id,'day'=>$week,'path'=>$path,
            'filename'=>$filename,'created_at'=>now(),'updated_at'=>now()]);
        return redirect('/reports?day='.$week)->with('ok','Report filed by week starting '.$week.'.');
    }

    public function download(Request $r,int $id)
    {
        $file=DB::table('reports')->find($id);
        abort_unless($file && ($r->user()->admin || $file->user_id==$r->user()->id),404);
        $name='GMET-'.$file->user_id.'-'.$file->day.'-'.$id.'.'.pathinfo($file->path,PATHINFO_EXTENSION);
        return Storage::disk('local')->download($file->path,$name,['Content-Type'=>'application/octet-stream','X-Content-Type-Options'=>'nosniff']);
    }
}
