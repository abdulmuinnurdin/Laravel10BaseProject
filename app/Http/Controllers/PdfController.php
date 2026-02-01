<?php

namespace App\Http\Controllers;

use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PdfController extends Controller
{
    protected $pdfService;

    public function __construct(PdfService $pdfService)
    {
        $this->pdfService = $pdfService;
    }

    /**
     * Generate and display PDF in browser
     */
    public function viewInvoice()
    {
        $data = [
            'company_name' => 'PT Contoh Indonesia',
            'invoice_number' => 'INV-2026-001',
            'date' => date('d/m/Y'),
            'customer_name' => 'John Doe',
            'customer_address' => 'Jl. Contoh No. 123, Jakarta',
            'items' => [
                ['description' => 'Produk A', 'qty' => 2, 'price' => 100000],
                ['description' => 'Produk B', 'qty' => 1, 'price' => 250000],
                ['description' => 'Produk C', 'qty' => 3, 'price' => 75000],
            ],
            'total' => 675000,
            'footer_note' => 'Pembayaran melalui transfer bank'
        ];

        return $this->pdfService->stream('pdfs.invoice', $data);
    }

    /**
     * Download PDF
     */
    public function downloadInvoice()
    {
        $data = [
            'company_name' => 'PT Contoh Indonesia',
            'invoice_number' => 'INV-2026-001',
            'date' => date('d/m/Y'),
            'customer_name' => 'John Doe',
            'items' => [
                ['description' => 'Produk A', 'qty' => 2, 'price' => 100000],
                ['description' => 'Produk B', 'qty' => 1, 'price' => 250000],
            ],
            'total' => 450000,
        ];

        return $this->pdfService->download('pdfs.invoice', $data, 'invoice-2026-001.pdf');
    }

    /**
     * Store PDF to storage
     */
    public function storeInvoice(Request $request)
    {
        $data = [
            'company_name' => 'PT Contoh Indonesia',
            'invoice_number' => 'INV-2026-001',
            'date' => date('d/m/Y'),
            'customer_name' => 'John Doe',
            'items' => [
                ['description' => 'Produk A', 'qty' => 2, 'price' => 100000],
                ['description' => 'Produk B', 'qty' => 1, 'price' => 250000],
            ],
            'total' => 450000,
        ];

        // Store to public disk (default)
        $result = $this->pdfService->store(
            template: 'pdfs.invoice',
            data: $data,
            filename: 'invoice-2026-001.pdf',
            disk: 'public', // bisa diganti: 'local', 's3', dll
            directory: 'invoices/2026',
            options: ['orientation' => 'portrait']
        );

        return response()->json([
            'message' => 'PDF berhasil disimpan',
            'data' => $result
        ]);
    }

    /**
     * Store PDF to different storage disks
     */
    public function storeToCustomDisk(Request $request)
    {
        $disk = $request->input('disk', 'public'); // public, local, s3, etc.
        $directory = $request->input('directory', 'pdfs');

        $data = [
            'company_name' => 'PT Contoh Indonesia',
            'invoice_number' => 'INV-2026-002',
            'date' => date('d/m/Y'),
            'customer_name' => 'Jane Smith',
            'items' => [
                ['description' => 'Service A', 'qty' => 1, 'price' => 500000],
            ],
            'total' => 500000,
        ];

        try {
            $result = $this->pdfService->store(
                template: 'pdfs.invoice',
                data: $data,
                filename: 'invoice-' . time() . '.pdf',
                disk: $disk,
                directory: $directory
            );

            return response()->json([
                'success' => true,
                'message' => "PDF berhasil disimpan ke disk: {$disk}",
                'data' => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if PDF exists
     */
    public function checkFile(Request $request)
    {
        $path = $request->input('path', 'invoices/2026/invoice-2026-001.pdf');
        $disk = $request->input('disk', 'public');

        $exists = $this->pdfService->exists($path, $disk);

        if ($exists) {
            $size = $this->pdfService->getSize($path, $disk);
            $lastModified = $this->pdfService->getLastModified($path, $disk);
            $url = $this->pdfService->getUrl($path, $disk);

            return response()->json([
                'exists' => true,
                'path' => $path,
                'disk' => $disk,
                'size' => $size,
                'size_formatted' => $this->formatBytes($size),
                'last_modified' => date('Y-m-d H:i:s', $lastModified),
                'url' => $url
            ]);
        }

        return response()->json([
            'exists' => false,
            'message' => 'File tidak ditemukan'
        ], 404);
    }

    /**
     * List PDF files in directory
     */
    public function listFiles(Request $request)
    {
        $directory = $request->input('directory', 'invoices/2026');
        $disk = $request->input('disk', 'public');

        $files = $this->pdfService->listFiles($directory, $disk);

        $fileDetails = array_map(function ($file) use ($disk) {
            return [
                'path' => $file,
                'size' => $this->pdfService->getSize($file, $disk),
                'last_modified' => date('Y-m-d H:i:s', $this->pdfService->getLastModified($file, $disk)),
                'url' => $this->pdfService->getUrl($file, $disk)
            ];
        }, $files);

        return response()->json([
            'directory' => $directory,
            'disk' => $disk,
            'count' => count($files),
            'files' => $fileDetails
        ]);
    }

    /**
     * Delete PDF file
     */
    public function deleteFile(Request $request)
    {
        $path = $request->input('path');
        $disk = $request->input('disk', 'public');

        if (!$path) {
            return response()->json([
                'success' => false,
                'message' => 'Path is required'
            ], 400);
        }

        $deleted = $this->pdfService->delete($path, $disk);

        if ($deleted) {
            return response()->json([
                'success' => true,
                'message' => 'File berhasil dihapus'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'File tidak ditemukan atau gagal dihapus'
        ], 404);
    }

    /**
     * Format bytes to human readable
     */
    private function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }
}
