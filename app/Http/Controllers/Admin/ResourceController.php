<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** One controller for every simple admin list. Each resource is described in definition(). */
class ResourceController extends Controller
{
    public const RESOURCES = ['students', 'teachers', 'courses', 'semesters', 'sections', 'users'];

    private const USER_FIELDS = ['name', 'email', 'password', 'status'];

    public function index(Request $request, string $resource)
    {
        $def = $this->definition($resource);
        $q = trim((string) $request->query('q'));
        $rows = $def['model']::query()->with($def['with'] ?? [])
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($def, $q) {
                foreach ($def['search'] as $path) {
                    [$relation, $column] = str_contains($path, '.') ? explode('.', $path) : [null, $path];
                    $relation
                        ? $w->orWhereHas($relation, fn ($r) => $r->where($column, 'like', "%$q%"))
                        : $w->orWhere($column, 'like', "%$q%");
                }
            }))
            ->latest('id')->paginate(15)->withQueryString();

        return view('admin.index', compact('def', 'resource', 'rows', 'q'));
    }

    public function create(string $resource)
    {
        return view('admin.form', ['def' => $this->definition($resource), 'resource' => $resource, 'row' => null]);
    }

    public function edit(string $resource, int $id)
    {
        $def = $this->definition($resource, $id);
        $row = $def['model']::findOrFail($id);
        $enrollments = $row instanceof Student
            ? $row->enrollments()->with('section.course', 'section.semester', 'latestScore')->get() : collect();

        return view('admin.form', compact('def', 'resource', 'row', 'enrollments'));
    }

    public function store(Request $request, string $resource)
    {
        return $this->save($request, $resource);
    }

    public function update(Request $request, string $resource, int $id)
    {
        return $this->save($request, $resource, $id);
    }

    public function destroy(Request $request, string $resource, int $id)
    {
        $def = $this->definition($resource);
        $row = $def['model']::findOrFail($id);
        $user = $row instanceof User ? $row : (isset($def['role']) ? $row->user : null);

        $reason = match (true) {
            $user?->is($request->user()) => 'You cannot delete your own account.',
            $row instanceof Section && $row->enrollments()->exists() => 'This section has enrolled students. Remove them first.',
            ($user?->teacher ?? (in_array($resource, ['courses', 'semesters']) ? $row : null))?->sections()->exists() => 'This record is used by one or more sections. Change or delete those sections first.',
            default => null,
        };
        if ($reason) {
            return back()->withErrors(['delete' => $reason]);
        }
        ($user ?? $row)->delete();

        return redirect()->route('admin.resource.index', $resource)->with('ok', ucfirst($def['singular']).' deleted.');
    }

    private function save(Request $request, string $resource, ?int $id = null)
    {
        $def = $this->definition($resource, $id);
        $row = $id ? $def['model']::findOrFail($id) : new $def['model'];
        $data = $request->validate(array_map(fn ($field) => $field['rules'], $def['fields']), [
            'name.unique' => 'This course already has a section with this name in the semester.',
        ]);
        if (($data['password'] ?? null) === null) {
            unset($data['password']);
        }

        DB::transaction(function () use ($def, $row, $data) {
            if (isset($def['role'])) {
                $user = $row->user ?? new User(['role' => $def['role']]);
                $user->fill(Arr::only($data, self::USER_FIELDS))->save();
                $row->user_id = $user->id;
                $data = Arr::except($data, self::USER_FIELDS);
            } elseif ($row instanceof User && ! $row->exists) {
                $row->role = 'admin';
            }
            $row->fill($data)->save();
            if ($row instanceof Semester && $row->is_active) {
                Semester::whereKeyNot($row->id)->update(['is_active' => false]);
            }
        });

        return redirect()->route('admin.resource.index', $resource)->with('ok', ucfirst($def['singular']).' saved.');
    }

    private function definition(string $resource, ?int $id = null): array
    {
        $unique = fn (string $table, string $column, ?int $ignore = null) => Rule::unique($table, $column)->ignore($ignore ?? $id);
        $text = fn (string $label, array $rules) => ['label' => $label, 'type' => 'text', 'rules' => $rules];
        $account = function (?int $userId) use ($unique, $text) {
            return [
                'name' => $text('Full name', ['required', 'string', 'max:100']),
                'email' => ['label' => 'Email', 'type' => 'email', 'rules' => ['required', 'email', 'max:150', $unique('users', 'email', $userId ?? 0)]],
                'password' => ['label' => $userId ? 'New password (leave empty to keep the old one)' : 'Password', 'type' => 'password', 'rules' => [$userId ? 'nullable' : 'required', 'string', 'min:8', 'max:72']],
                'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['active' => 'Active', 'inactive' => 'Inactive'],
                    'rules' => ['required', Rule::in($userId && $userId === auth()->id() ? ['active'] : ['active', 'inactive'])]],
            ];
        };
        $phone = $text('Phone', ['nullable', 'string', 'max:20']);

        return match ($resource) {
            'students' => [
                'model' => Student::class, 'title' => 'Students', 'singular' => 'student', 'role' => 'student', 'with' => ['user'],
                'columns' => ['Student ID' => 'reg_no', 'Name' => 'user.name', 'Email' => 'user.email', 'Program' => 'program', 'Batch' => 'batch', 'Status' => 'user.status'],
                'search' => ['reg_no', 'user.name', 'user.email'],
                'delete' => 'This also deletes the attendance, marks, activity and scores of this student.',
                'fields' => $account($id ? Student::findOrFail($id)->user_id : null) + [
                    'reg_no' => $text('Student ID', ['required', 'string', 'max:30', $unique('students', 'reg_no')]),
                    'program' => $text('Program', ['nullable', 'string', 'max:50']),
                    'batch' => $text('Batch', ['nullable', 'string', 'max:20']),
                    'phone' => $phone,
                ],
            ],
            'teachers' => [
                'model' => Teacher::class, 'title' => 'Teachers', 'singular' => 'teacher', 'role' => 'teacher', 'with' => ['user'],
                'columns' => ['Employee no.' => 'employee_no', 'Name' => 'user.name', 'Email' => 'user.email', 'Department' => 'department', 'Status' => 'user.status'],
                'search' => ['employee_no', 'user.name', 'user.email', 'department'],
                'fields' => $account($id ? Teacher::findOrFail($id)->user_id : null) + [
                    'employee_no' => $text('Employee no.', ['required', 'string', 'max:30', $unique('teachers', 'employee_no')]),
                    'department' => $text('Department', ['nullable', 'string', 'max:100']),
                    'phone' => $phone,
                ],
            ],
            'courses' => [
                'model' => Course::class, 'title' => 'Courses', 'singular' => 'course',
                'columns' => ['Code' => 'code', 'Title' => 'title', 'Credit hours' => 'credit_hours'],
                'search' => ['code', 'title'],
                'fields' => [
                    'code' => $text('Code', ['required', 'string', 'max:20', $unique('courses', 'code')]),
                    'title' => $text('Title', ['required', 'string', 'max:150']),
                    'credit_hours' => ['label' => 'Credit hours', 'type' => 'number', 'rules' => ['required', 'integer', 'between:1,6']],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:2000']],
                ],
            ],
            'semesters' => [
                'model' => Semester::class, 'title' => 'Semesters', 'singular' => 'semester',
                'columns' => ['Title' => 'title', 'Start' => 'start_date', 'End' => 'end_date', 'Active' => 'is_active'],
                'search' => ['title'],
                'fields' => [
                    'title' => $text('Title', ['required', 'string', 'max:50', $unique('semesters', 'title')]),
                    'start_date' => ['label' => 'Start date', 'type' => 'date', 'rules' => ['required', 'date']],
                    'end_date' => ['label' => 'End date', 'type' => 'date', 'rules' => ['required', 'date', 'after:start_date']],
                    'is_active' => ['label' => 'Current semester', 'type' => 'select', 'options' => ['0' => 'No', '1' => 'Yes'], 'rules' => ['required', 'boolean']],
                ],
            ],
            'sections' => [
                'model' => Section::class, 'title' => 'Sections', 'singular' => 'section', 'with' => ['course', 'semester', 'teacher.user'],
                'columns' => ['Course' => 'course.code', 'Title' => 'course.title', 'Section' => 'name', 'Semester' => 'semester.title', 'Teacher' => 'teacher.user.name'],
                'search' => ['name', 'course.code', 'course.title', 'semester.title'],
                'fields' => [
                    'course_id' => ['label' => 'Course', 'type' => 'select', 'options' => Course::orderBy('code')->get()->mapWithKeys(fn ($c) => [$c->id => "$c->code $c->title"])->all(), 'rules' => ['required', 'exists:courses,id']],
                    'semester_id' => ['label' => 'Semester', 'type' => 'select', 'options' => Semester::latest('start_date')->pluck('title', 'id')->all(), 'rules' => ['required', 'exists:semesters,id']],
                    'teacher_id' => ['label' => 'Teacher', 'type' => 'select', 'options' => Teacher::with('user')->get()->pluck('user.name', 'id')->all(), 'rules' => ['required', 'exists:teachers,id']],
                    'name' => $text('Section name', ['required', 'string', 'max:20', $unique('sections', 'name')
                        ->where('course_id', request('course_id'))->where('semester_id', request('semester_id'))]),
                ],
            ],
            'users' => [
                'model' => User::class, 'title' => 'User Accounts', 'singular' => 'admin account',
                'columns' => ['Name' => 'name', 'Email' => 'email', 'Role' => 'role', 'Status' => 'status'],
                'search' => ['name', 'email', 'role'],
                'delete' => 'Deleting a student account also deletes the records of that student.',
                'fields' => $account($id),
            ],
        };
    }
}
