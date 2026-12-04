<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Job;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JobController extends Controller
{
    /**
     * List public job postings with optional filters (lokasi, tipe, q).
     */
    public function index(Request $request): JsonResponse
    {
        $jobs = Job::with('company')
            ->filter($request->only(['lokasi', 'tipe', 'q']))
            ->latest('id')
            ->get();

        return response()->json([
            'data' => $jobs,
        ], 200);
    }

    /**
     * Show a single job posting.
     */
    public function show(int|string $id): JsonResponse
    {
        $job = Job::with('company')->find($id);

        if (! $job) {
            return response()->json([
                'message' => 'Lowongan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'data' => $job,
        ], 200);
    }

    /**
     * Create a new job posting for the authenticated company user.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'perusahaan' || ! $user->company) {
            return response()->json([
                'message' => 'Hanya akun perusahaan yang dapat membuat lowongan.',
            ], 403);
        }

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['required', 'string'],
            'lokasi' => ['required', 'string', 'max:255'],
            'tipe' => ['required', 'in:magang,paruh_waktu'],
            'deadline' => ['required', 'date'],
            'status' => ['sometimes', 'in:buka,tutup'],
        ]);

        $job = $user->company->jobs()->create([
            'judul' => $validated['judul'],
            'deskripsi' => $validated['deskripsi'],
            'lokasi' => $validated['lokasi'],
            'tipe' => $validated['tipe'],
            'deadline' => $validated['deadline'],
            'status' => $validated['status'] ?? 'buka',
        ]);

        return response()->json([
            'data' => $job->load('company'),
        ], 201);
    }

    /**
     * Update an existing job posting owned by the authenticated company user.
     */
    public function update(Request $request, int|string $id): JsonResponse
    {
        $job = Job::with('company')->find($id);

        if (! $job) {
            return response()->json([
                'message' => 'Lowongan tidak ditemukan.',
            ], 404);
        }

        $user = $request->user();
        if ($user->role !== 'perusahaan' || $job->company?->user_id !== $user->id) {
            return response()->json([
                'message' => 'Anda tidak berhak mengubah lowongan ini.',
            ], 403);
        }

        $validated = $request->validate([
            'judul' => ['sometimes', 'required', 'string', 'max:255'],
            'deskripsi' => ['sometimes', 'required', 'string'],
            'lokasi' => ['sometimes', 'required', 'string', 'max:255'],
            'tipe' => ['sometimes', 'required', 'in:magang,paruh_waktu'],
            'deadline' => ['sometimes', 'required', 'date'],
            'status' => ['sometimes', 'required', 'in:buka,tutup'],
        ]);

        $job->update($validated);

        return response()->json([
            'data' => $job->fresh('company'),
        ], 200);
    }

    /**
     * Delete an existing job posting owned by the authenticated company user.
     */
    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $job = Job::with('company')->find($id);

        if (! $job) {
            return response()->json([
                'message' => 'Lowongan tidak ditemukan.',
            ], 404);
        }

        $user = $request->user();
        if ($user->role !== 'perusahaan' || $job->company?->user_id !== $user->id) {
            return response()->json([
                'message' => 'Anda tidak berhak menghapus lowongan ini.',
            ], 403);
        }

        $job->delete();

        return response()->json([
            'message' => 'Lowongan berhasil dihapus.',
        ], 200);
    }
}
