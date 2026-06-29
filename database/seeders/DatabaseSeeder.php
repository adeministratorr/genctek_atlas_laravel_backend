<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Project;
use App\Models\StudyGroup;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@genctek.org'],
            [
                'name' => 'Sistem Yoneticisi',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'is_approved' => true,
                'approved_at' => now(),
                'xp' => 9999,
                'badges' => ['admin-badge'],
            ],
        );

        $teacher = User::updateOrCreate(
            ['email' => 'teacher@genctek.org'],
            [
                'name' => 'Mehmet Demir',
                'password' => Hash::make('password'),
                'phone' => '5551112233',
                'role' => User::ROLE_TEACHER,
                'city' => 'Konya',
                'district' => 'Selcuklu',
                'school_id' => 'static-42-selcuklu-0',
                'school_name' => 'Selcuklu Mesleki ve Teknik Anadolu Lisesi',
                'is_approved' => true,
                'approved_at' => now(),
            ],
        );

        $student = User::updateOrCreate(
            ['email' => 'student@genctek.org'],
            [
                'name' => 'Ali Kaya',
                'password' => Hash::make('password'),
                'phone' => '5552223344',
                'role' => User::ROLE_STUDENT,
                'city' => 'Konya',
                'district' => 'Selcuklu',
                'school_id' => 'static-42-selcuklu-0',
                'school_name' => 'Selcuklu Mesleki ve Teknik Anadolu Lisesi',
                'student_profile' => ['sinif' => '10. Sinif', 'teacherId' => (string) $teacher->id, 'isStudentRep' => false],
                'is_approved' => true,
                'approved_at' => now(),
            ],
        );

        $event = Event::firstOrCreate(
            ['title' => 'Selcuklu MTAL Robotik Kodlama Senligi'],
            [
                'theme' => 'robotik-kodlama',
                'format' => 'Yuz Yuze',
                'city' => 'Konya',
                'district' => 'Selcuklu',
                'scope' => 'okul',
                'event_status' => 'gerceklesti',
                'event_date' => '2026-04-01',
                'participant_count' => 120,
                'description' => 'Robotik kodlama ve teknoloji projeleri senligi.',
                'link' => 'https://seltem.meb.k12.tr/',
                'school' => ['ad' => 'Selcuklu Mesleki ve Teknik Anadolu Lisesi'],
                'organizing_cities' => ['Konya'],
                'is_approved' => true,
                'is_featured' => true,
                'creator_id' => $teacher->id,
                'reviewed_by' => $admin->id,
                'approved_at' => now(),
            ],
        );

        Project::firstOrCreate(
            ['title' => 'ROS Tabanli Otonom Kaleci'],
            [
                'event_id' => $event->id,
                'theme' => 'robotik-kodlama',
                'track' => 'Robotik',
                'team_name' => 'Atlas Takimi',
                'participating_cities' => ['Konya'],
                'description' => 'Otonom robot kaleci projesi.',
                'github_link' => 'https://github.com/genctek-atlas/ros-goalkeeper',
                'ethics_checked' => true,
                'is_approved' => true,
                'is_featured' => false,
                'user_id' => $student->id,
                'reviewed_by' => $admin->id,
                'approved_at' => now(),
            ],
        );

        $group = StudyGroup::firstOrCreate(
            ['title' => 'Yapay Zeka Calisma Grubu'],
            [
                'description' => 'Okul ici yapay zeka proje grubu.',
                'theme' => 'vibe-coding',
                'city' => 'Konya',
                'district' => 'Selcuklu',
                'school_id' => 'static-42-selcuklu-0',
                'creator_id' => $teacher->id,
                'invite_code' => 'ATLAS1',
            ],
        );
        $group->members()->syncWithoutDetaching([$teacher->id, $student->id]);

        $this->call(DistrictSeeder::class);
        $this->call(SchoolSeeder::class);
        $this->call(FirebaseSeedSeeder::class);
    }
}
