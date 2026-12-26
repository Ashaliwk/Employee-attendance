<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB,Storage};
use Tests\TestCase;
use ZipArchive;

class OfficeTest extends TestCase
{
    use RefreshDatabase;
    private User $admin, $worker, $other;
    private string $day='2026-12-14';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->parse('2026-12-14 10:00:00'));
        foreach (['admin','worker','other'] as $role) {
            $this->$role=User::forceCreate(['email'=>$role.'@example.test','name'=>ucfirst($role),
                'password'=>'Test-only-example','active'=>true,'admin'=>$role==='admin']);
        }
    }

    public function test_authentication_and_pages(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->post('/login',['email'=>$this->admin->email,'password'=>'Test-only-example'])->assertRedirect('/');
        $this->get('/admin')->assertNotFound();
        foreach (['/','/attendance','/tasks','/reports','/messages','/account'] as $url)
            $this->get($url)->assertOk()->assertDontSee('Admin panel');
        foreach (['/backend','/backend/tasks','/backend/messages','/backend/employees','/backend/employees?edit=2','/backend/attendance-report'] as $url)
            $this->get($url)->assertOk();
        $this->post('/logout')->assertRedirect('/login');
        $this->actingAs($this->worker);
        foreach (['/','/attendance','/tasks','/reports','/messages','/account'] as $url)
            $this->get($url)->assertOk()->assertDontSee('Admin panel');
        $this->get('/backend')->assertForbidden();
        $this->get('/backend/export?day='.$this->day)->assertForbidden();
        $this->post('/backend/employees',['admin'=>1])->assertForbidden();
        $this->post('/backend/settings',['deadline'=>'23:59'])->assertForbidden();
    }

    public function test_staff_and_roles(): void
    {
        $staff=['name'=>'New employee','department'=>'Design','active'=>1,'admin'=>0,
            'email'=>'new@example.test','password'=>'Initial-pass-012'];
        $this->actingAs($this->admin)->post('/backend/employees',$staff)->assertSessionHasNoErrors();
        $new=User::whereEmail($staff['email'])->firstOrFail();
        $this->assertFalse((bool)$new->admin);
        $staff['id']=$new->id;
        $staff['password']='';
        $staff['admin']=1;
        $this->post('/backend/employees',$staff)->assertSessionHasNoErrors();
        $this->actingAs($new->fresh())->get('/backend')->assertOk();
        $staff['active']=0;
        $this->post('/backend/employees',$staff)->assertForbidden();
        $this->actingAs($this->admin)->post('/backend/employees',$staff)->assertSessionHasNoErrors();
        $this->actingAs($new->fresh())->get('/')->assertForbidden();
    }

    public function test_attendance_history_and_csv(): void
    {
        $row=['user_id'=>$this->worker->id,'day'=>$this->day,'status'=>'Late'];
        $this->actingAs($this->worker)->post('/backend/attendance',$row)->assertForbidden();
        $this->actingAs($this->admin)->post('/backend/attendance',['user_id'=>$this->worker->id,'day'=>$this->day,'status'=>'On leave'])->assertSessionHasErrors('status');
        $this->post('/backend/attendance',$row)->assertSessionHasNoErrors();
        $this->get('/backend/export?day='.$this->day)->assertStreamedContent("Date,Name,Department,Status\n2026-12-14,Admin,Administration,Unmarked\n2026-12-14,Other,Administration,Unmarked\n2026-12-14,Worker,Administration,Late\n");
        $row['status']='Absent';
        $this->post('/backend/attendance',$row)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('attendance',1);
        $this->assertDatabaseCount('changes',2);
        $this->assertDatabaseHas('attendance',['status'=>'Absent','arrival'=>null,'departure'=>null]);
        $this->get('/attendance')->assertOk()->assertDontSee('Check in')->assertDontSee('Check out')->assertSee('Absent');
        $this->actingAs($this->worker)->get('/attendance')->assertSee('Absent')->assertDontSee('Check in')->assertDontSee('Check out');
        $this->actingAs($this->other)->get('/attendance?person=2')->assertDontSee('Worker');
    }

    public function test_task_deadline_and_ownership(): void
    {
        $this->actingAs($this->admin)->post('/backend/settings',['deadline'=>'10:00'])->assertSessionHasNoErrors();
        $data=['title'=>'Prepare ledger','status'=>'In progress'];
        $this->actingAs($this->worker)->post('/tasks',$data)->assertSessionHasNoErrors();
        $data['id']=DB::table('tasks')->value('id');
        $data['status']='Completed';
        $this->actingAs($this->other)->post('/tasks',$data)->assertForbidden();
        $this->get('/tasks')->assertDontSee('Prepare ledger');
        $this->actingAs($this->worker)->get('/tasks')->assertSee('Prepare ledger');
        $this->post('/tasks',$data)->assertSessionHasNoErrors();
        $this->travel(1)->minutes();
        $this->post('/tasks',$data)->assertSessionHasErrors('task');
        $this->assertDatabaseCount('tasks',1);
        $this->actingAs($this->admin)->get('/tasks')->assertSee('Prepare ledger');
    }

    public function test_message_privacy_and_reply(): void
    {
        $this->actingAs($this->worker)->post('/messages',['category'=>'Late arrival','day'=>$this->day,'body'=>'Delayed by traffic'])->assertSessionHasNoErrors();
        $this->actingAs($this->worker)->get('/')->assertDontSee('Recent messages')->assertDontSee('Delayed by traffic');
        $this->actingAs($this->worker)->get('/messages')->assertOk()->assertDontSee('Delayed by traffic');
        $this->actingAs($this->other)->get('/messages')->assertOk()->assertDontSee('Delayed by traffic');
        $this->get('/backend/messages')->assertForbidden();
        $this->post('/backend/messages/1',['status'=>'Approved'])->assertForbidden();
        $this->actingAs($this->admin)->get('/backend')->assertSee('Late arrival')->assertSee('Delayed by traffic');
        $this->get('/backend/messages')->assertOk()->assertSee('Delayed by traffic');
        $this->get('/')->assertSee('Late arrival');
        $this->get('/messages')->assertSee('Delayed by traffic');
        $this->post('/backend/messages/1',['status'=>'Approved','reply'=>'Thanks for the update'])->assertSessionHasNoErrors();
        $this->get('/backend/messages')->assertSee('Thanks for the update');
        $this->actingAs($this->worker)->get('/messages')->assertSee('Approved')->assertSee('Thanks for the update')->assertSee('Delayed by traffic');
        $this->actingAs($this->other)->get('/messages')->assertDontSee('Thanks for the update')->assertDontSee('Delayed by traffic');
        $this->assertDatabaseCount('attendance',0);
    }

    public function test_private_uploads(): void
    {
        Storage::fake('local');
        $this->actingAs($this->worker);
        $upload=fn($name,$bytes)=>$this->post('/reports',['day'=>$this->day,'file'=>UploadedFile::fake()->createWithContent($name,$bytes)]);
        $upload('invalid.pdf','invalid')->assertSessionHasErrors('file');
        $upload('report.pdf',"%PDF-1.4\n%%EOF")->assertSessionHasNoErrors();
        $path=tempnam(sys_get_temp_dir(),'word');
        $zip=new ZipArchive();
        $zip->open($path,ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml','<document/>');
        $zip->addFromString('[Content_Types].xml','<Types/>');
        $zip->close();
        $upload('report.docx',file_get_contents($path))->assertSessionHasNoErrors();
        unlink($path);
        $this->get('/reports')->assertSee('report.docx');
        $this->get('/reports/1')->assertDownload();
        $this->actingAs($this->other)->get('/reports/1')->assertNotFound();
        $this->actingAs($this->admin)->get('/reports/2')->assertDownload();
    }

    public function test_logo_admin_task_timeline_and_task_attachments(): void
    {
        Storage::fake('local');
        $this->get('/login')->assertOk()->assertSee('gmet-logo.jpg');
        $this->actingAs($this->admin)->get('/')->assertOk()->assertSee('gmet-logo.jpg');

        // Non-admin cannot post to backend/tasks
        $this->actingAs($this->worker)->post('/backend/tasks', [
            'user_id' => $this->worker->id,
            'day' => $this->day,
            'title' => 'Unauthorized task',
            'status' => 'Pending',
        ])->assertForbidden();

        // Admin inserts daily task with timeline even past employee deadline
        $this->actingAs($this->admin)->post('/backend/settings', ['deadline' => '09:00'])->assertSessionHasNoErrors();
        $this->post('/backend/tasks', [
            'user_id' => $this->worker->id,
            'day' => $this->day,
            'start_time' => '14:00',
            'end_time' => '11:00',
            'title' => 'Bad timeline',
            'status' => 'Pending',
        ])->assertSessionHasErrors('end_time');

        $this->post('/backend/tasks', [
            'user_id' => $this->worker->id,
            'day' => $this->day,
            'start_time' => '09:00',
            'end_time' => '11:30',
            'title' => 'Survey site A',
            'status' => 'In progress',
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->worker)->get('/tasks')->assertSee('Survey site A')->assertSee('9:00 AM');

        // Employee submits daily tasks with PDF and PNG image attachments before deadline
        $this->actingAs($this->admin)->post('/backend/settings', ['deadline' => '18:00'])->assertSessionHasNoErrors();
        $this->actingAs($this->worker);

        $this->post('/tasks', [
            'title' => 'Invalid file task',
            'status' => 'Pending',
            'attachment' => UploadedFile::fake()->createWithContent('bad.png', 'not-an-image'),
        ])->assertSessionHasErrors('attachment');

        $this->post('/tasks', [
            'title' => 'Field photo task',
            'status' => 'Completed',
            'start_time' => '12:00',
            'end_time' => '13:00',
            'attachment' => UploadedFile::fake()->createWithContent('site.png', "\x89PNG\r\n\x1A\n" . str_repeat("\0", 16)),
        ])->assertSessionHasNoErrors();

        $this->post('/tasks', [
            'title' => 'PDF brief task',
            'status' => 'In progress',
            'attachment' => UploadedFile::fake()->createWithContent('brief.pdf', "%PDF-1.4\n%%EOF"),
        ])->assertSessionHasNoErrors();

        $photoTaskId = DB::table('tasks')->where('title', 'Field photo task')->value('id');
        $this->get("/tasks/{$photoTaskId}/attachment")->assertDownload();
        $this->get("/tasks/{$photoTaskId}/attachment?preview=1")->assertOk();
        $this->actingAs($this->other)->get("/tasks/{$photoTaskId}/attachment")->assertNotFound();
        $this->actingAs($this->other)->get('/tasks?person=' . $this->worker->id)->assertDontSee('Field photo task')->assertDontSee('PDF brief task');
        $this->actingAs($this->other)->get('/?person=' . $this->worker->id)->assertDontSee('Field photo task')->assertDontSee('Worker');
        $this->actingAs($this->admin)->get("/tasks/{$photoTaskId}/attachment")->assertDownload();

        // Employee-submitted tasks appear in the backend admin panel and can be saved/exported there
        $this->get('/backend')->assertOk()->assertSee('Field photo task')->assertSee('PDF brief task')->assertSee('site.png');
        $this->get('/backend/tasks')->assertOk()->assertSee('Field photo task')->assertSee('brief.pdf');
        $this->post('/backend/tasks', [
            'id' => $photoTaskId,
            'user_id' => $this->worker->id,
            'day' => $this->day,
            'start_time' => '12:00',
            'end_time' => '13:30',
            'title' => 'Field photo task verified',
            'status' => 'Completed',
            'redirect_to' => 'dashboard',
        ])->assertRedirect('/backend?day=' . $this->day);
        $this->get('/backend')->assertSee('Field photo task verified');
        $tasksCsv = $this->get('/backend/tasks/export?day=' . $this->day);
        $tasksCsv->assertOk();
        $this->assertStringContainsString('Field photo task verified', $tasksCsv->streamedContent());
    }

    public function test_admin_all_employees_attendance_report(): void
    {
        $this->actingAs($this->worker)->get('/backend/attendance-report')->assertForbidden();
        $this->actingAs($this->worker)->get('/backend/attendance-report/export')->assertForbidden();

        $this->actingAs($this->admin)->post('/backend/attendance', [
            'user_id' => $this->worker->id,
            'day' => $this->day,
            'status' => 'Present',
        ])->assertSessionHasNoErrors();

        $this->post('/backend/attendance', [
            'user_id' => $this->other->id,
            'day' => $this->day,
            'status' => 'Absent',
        ])->assertSessionHasNoErrors();

        $this->get('/backend/attendance-report?from=' . $this->day . '&to=' . $this->day)
            ->assertOk()
            ->assertSee('GMET All-Employees Attendance Report')
            ->assertSee('Worker')
            ->assertSee('Other')
            ->assertSee('50%')
            ->assertDontSee('Check in')
            ->assertDontSee('Check out')
            ->assertDontSee('On leave');

        $csv = $this->get('/backend/attendance-report/export?from=' . $this->day . '&to=' . $this->day);
        $csv->assertOk();
        $content = $csv->streamedContent();
        $this->assertStringContainsString('Worker,Administration,Active,1,0,0,1,100%', $content);
        $this->assertStringContainsString('Other,Administration,Active,0,0,1,1,0%', $content);
    }
}
