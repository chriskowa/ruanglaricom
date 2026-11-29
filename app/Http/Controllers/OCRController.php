<?php

namespace App\Http\Controllers;

use App\Services\OpenAiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OCRController extends Controller
{
    public function scanKTP(Request $request, OpenAiService $openAi)
    {
        $request->validate([
            'image' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:8192'],
            'text' => ['nullable', 'string', 'max:10000'],
        ], [
            'image.mimes' => 'Format gambar harus JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran foto maksimal 8 MB.',
        ]);

        if (! $request->hasFile('image') && ! $request->filled('text')) {
            return response()->json([
                'success' => false,
                'message' => 'Harap unggah foto KTP, KIA, atau SIM terlebih dahulu.',
            ], 422);
        }

        $tempPath = null;

        try {
            $base64DataUri = null;
            $rawText = null;

            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $mimeType = $file->getMimeType() ?: 'image/jpeg';
                $tempPath = $file->getRealPath() ?: null;
                $binary = $tempPath ? file_get_contents($tempPath) : false;

                // Hapus file temp PHP segera setelah dibaca ke memori agar tidak pernah menumpuk di disk
                if ($tempPath && is_file($tempPath)) {
                    @unlink($tempPath);
                    $tempPath = null;
                }

                if ($binary === false || $binary === '') {
                    return response()->json([
                        'success' => false,
                        'message' => 'File gambar tidak dapat dibaca. Silakan coba unggah ulang.',
                    ], 422);
                }
                $base64DataUri = 'data:' . $mimeType . ';base64,' . base64_encode($binary);
                unset($binary);
            } else {
                $rawText = (string) $request->input('text');
            }

            $data = $openAi->extractIdentityDocument($base64DataUri, $rawText);
            unset($base64DataUri);

            $hasAnyField = ! empty($data['nik'])
                || ! empty($data['name'])
                || ! empty($data['date_of_birth'])
                || ! empty($data['gender'])
                || ! empty($data['address'])
                || ! empty($data['blood_type']);

            if (! empty($data['error']) && ! $hasAnyField) {
                return response()->json([
                    'success' => false,
                    'message' => $data['error'],
                ], 422);
            }

            if (! $hasAnyField) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak terbaca dari foto. Pastikan foto KTP/KIA/SIM jelas, tidak silau, dan tidak terpotong.',
                ], 422);
            }

            unset($data['error'], $data['_model']);

            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        } catch (\RuntimeException $e) {
            Log::warning('OCR identity scan runtime error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca foto kartu identitas. Silakan coba lagi atau isi data secara manual.',
            ], 500);
        } catch (\Throwable $e) {
            Log::error('OCR Exception: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses gambar. Silakan isi data secara manual.',
            ], 500);
        } finally {
            if ($tempPath && is_file($tempPath)) {
                @unlink($tempPath);
            }
        }
    }
}
