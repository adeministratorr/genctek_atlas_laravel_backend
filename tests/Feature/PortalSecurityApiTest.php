<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\StudyGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PortalSecurityApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_group_details_are_not_visible_to_unrelated_students(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER, 'school_id' => 'school-a']);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT, 'school_id' => 'school-b']);
        $group = StudyGroup::create([
            'title' => 'Kapali Grup',
            'theme' => 'vibe-coding',
            'city' => 'Konya',
            'school_id' => 'school-a',
            'creator_id' => $teacher->id,
            'invite_code' => 'SECRET',
        ]);
        $group->members()->attach($teacher->id);

        Sanctum::actingAs($student);

        $this->getJson('/api/groups/'.$group->id)->assertForbidden();
    }

    public function test_conversation_messages_are_limited_to_participants(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $outsider = User::factory()->create();
        $conversation = Conversation::create(['city' => 'Konya']);
        $conversation->participants()->attach([$sender->id, $receiver->id]);
        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $sender->id,
            'body' => 'Merhaba',
        ]);

        Sanctum::actingAs($outsider);
        $this->getJson('/api/conversations/'.$conversation->id.'/messages')->assertForbidden();

        Sanctum::actingAs($receiver);
        $this->getJson('/api/conversations/'.$conversation->id.'/messages')
            ->assertOk()
            ->assertJsonFragment(['mesaj' => 'Merhaba']);
    }

    public function test_conversation_message_can_include_attachments_without_text(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $conversation = Conversation::create(['city' => 'Konya', 'type' => 'direct']);
        $conversation->participants()->attach([$sender->id, $receiver->id]);

        Sanctum::actingAs($sender);

        $this->postJson('/api/conversations/'.$conversation->id.'/messages', [
            'attachments' => [
                ['url' => 'https://example.com/belge.pdf', 'name' => 'Belge.pdf', 'mimeType' => 'application/pdf', 'size' => 1234],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.attachments.0.name', 'Belge.pdf');
    }

    public function test_group_conversation_is_created_for_group_members_only(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER, 'school_id' => 'school-a']);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT, 'school_id' => 'school-a']);
        $outsider = User::factory()->create(['role' => User::ROLE_STUDENT, 'school_id' => 'school-b']);
        $group = StudyGroup::create([
            'title' => 'Robotik Ekibi',
            'theme' => 'robotik-kodlama',
            'city' => 'Konya',
            'school_id' => 'school-a',
            'creator_id' => $teacher->id,
            'invite_code' => 'ROBOT1',
        ]);
        $group->members()->attach([$teacher->id, $student->id]);

        Sanctum::actingAs($outsider);
        $this->postJson('/api/groups/'.$group->id.'/conversation')->assertForbidden();

        Sanctum::actingAs($student);
        $this->postJson('/api/groups/'.$group->id.'/conversation')
            ->assertOk()
            ->assertJsonPath('data.type', 'group')
            ->assertJsonPath('data.studyGroupId', $group->id)
            ->assertJsonFragment(['id' => $teacher->id])
            ->assertJsonFragment(['id' => $student->id]);
    }

    public function test_upload_validation_limits_file_types(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create(['role' => User::ROLE_TEACHER]));

        $this->post('/api/uploads', [
            'category' => 'image',
            'file' => UploadedFile::fake()->create('payload.pdf', 10, 'application/pdf'),
        ])->assertStatus(422);

        $this->post('/api/uploads', [
            'category' => 'image',
            'file' => UploadedFile::fake()->create('poster.png', 10, 'image/png'),
        ])->assertCreated()
            ->assertJsonStructure(['data' => ['id', 'url', 'path', 'category']]);
    }
}
