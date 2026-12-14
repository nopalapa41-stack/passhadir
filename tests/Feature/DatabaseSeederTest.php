<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_seeded_classes_replace_tkj_and_use_random_nisn(): void
    {
        $this->assertDatabaseMissing('departments', ['code' => 'TKJ']);
        $this->assertDatabaseMissing('school_classes', ['class_code' => 'XI TKJ 1']);

        foreach (['TKR', 'TPM', 'TITL'] as $departmentCode) {
            $this->assertDatabaseHas('departments', ['code' => $departmentCode]);
        }

        foreach (['XII TKR 1', 'XII TPM 1', 'XII TITL 1'] as $classCode) {
            $class = SchoolClass::where('class_code', $classCode)->firstOrFail();
            $count = $class->students()->count();

            $this->assertGreaterThanOrEqual(28, $count, "{$classCode} has fewer than 28 students.");
            $this->assertLessThanOrEqual(42, $count, "{$classCode} has more than 42 students.");
        }

        $students = Student::all();

        $this->assertSame($students->count(), $students->unique('nis')->count());
        $this->assertTrue($students->every(fn (Student $student) => preg_match('/^\d{10}$/', $student->nis) === 1));
    }
}
