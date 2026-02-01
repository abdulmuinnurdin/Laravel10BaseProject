<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Exception;

class PdfService
{
    /**
     * Generate PDF from template with data
     *
     * @param string $template Blade template path (e.g., 'pdfs.invoice')
     * @param array $data Data to pass to the template
     * @param array $options PDF options (orientation, paper size, etc.)
     * @return \Barryvdh\DomPDF\PDF
     */
    public function generate(string $template, array $data = [], array $options = [])
    {
        $pdf = Pdf::loadView($template, $data);

        // Set orientation (portrait or landscape)
        if (isset($options['orientation'])) {
            $pdf->setPaper('a4', $options['orientation']);
        }

        // Set custom paper size if provided
        if (isset($options['paper'])) {
            $orientation = $options['orientation'] ?? 'portrait';
            $pdf->setPaper($options['paper'], $orientation);
        }

        return $pdf;
    }

    /**
     * Store PDF to storage disk
     *
     * @param string $template Blade template path
     * @param array $data Data to pass to template
     * @param string $filename Filename to save (e.g., 'invoice_123.pdf')
     * @param string $disk Storage disk (public, local, s3, etc.)
     * @param string|null $directory Directory path within disk
     * @param array $options PDF generation options
     * @return array Contains 'path' and 'disk'
     * @throws Exception
     */
    public function store(
        string $template,
        array $data,
        string $filename,
        string $disk = 'public',
        ?string $directory = null,
        array $options = []
    ): array {
        try {
            // Generate PDF
            $pdf = $this->generate($template, $data, $options);
            
            // Build full path
            $path = $directory ? trim($directory, '/') . '/' . $filename : $filename;
            
            // Get PDF content
            $content = $pdf->output();
            
            // Store to disk
            Storage::disk($disk)->put($path, $content);
            
            return [
                'path' => $path,
                'disk' => $disk,
                'url' => $this->getUrl($path, $disk),
                'full_path' => Storage::disk($disk)->path($path)
            ];
        } catch (Exception $e) {
            throw new Exception("Failed to store PDF: " . $e->getMessage());
        }
    }

    /**
     * Check if PDF file exists in storage
     *
     * @param string $path File path
     * @param string $disk Storage disk
     * @return bool
     */
    public function exists(string $path, string $disk = 'public'): bool
    {
        return Storage::disk($disk)->exists($path);
    }

    /**
     * Get PDF file from storage
     *
     * @param string $path File path
     * @param string $disk Storage disk
     * @return string|null File content or null if not found
     */
    public function get(string $path, string $disk = 'public'): ?string
    {
        if (!$this->exists($path, $disk)) {
            return null;
        }

        return Storage::disk($disk)->get($path);
    }

    /**
     * Delete PDF file from storage
     *
     * @param string $path File path
     * @param string $disk Storage disk
     * @return bool
     */
    public function delete(string $path, string $disk = 'public'): bool
    {
        if (!$this->exists($path, $disk)) {
            return false;
        }

        return Storage::disk($disk)->delete($path);
    }

    /**
     * Get URL for stored PDF
     *
     * @param string $path File path
     * @param string $disk Storage disk
     * @return string|null
     */
    public function getUrl(string $path, string $disk = 'public'): ?string
    {
        if (!$this->exists($path, $disk)) {
            return null;
        }

        return Storage::disk($disk)->url($path);
    }

    /**
     * Download PDF directly (stream to browser)
     *
     * @param string $template Blade template path
     * @param array $data Data to pass to template
     * @param string $filename Download filename
     * @param array $options PDF generation options
     * @return \Illuminate\Http\Response
     */
    public function download(string $template, array $data, string $filename, array $options = [])
    {
        $pdf = $this->generate($template, $data, $options);
        return $pdf->download($filename);
    }

    /**
     * Stream PDF to browser (inline view)
     *
     * @param string $template Blade template path
     * @param array $data Data to pass to template
     * @param array $options PDF generation options
     * @return \Illuminate\Http\Response
     */
    public function stream(string $template, array $data, array $options = [])
    {
        $pdf = $this->generate($template, $data, $options);
        return $pdf->stream();
    }

    /**
     * Get file size in bytes
     *
     * @param string $path File path
     * @param string $disk Storage disk
     * @return int|null
     */
    public function getSize(string $path, string $disk = 'public'): ?int
    {
        if (!$this->exists($path, $disk)) {
            return null;
        }

        return Storage::disk($disk)->size($path);
    }

    /**
     * Get file last modified timestamp
     *
     * @param string $path File path
     * @param string $disk Storage disk
     * @return int|null
     */
    public function getLastModified(string $path, string $disk = 'public'): ?int
    {
        if (!$this->exists($path, $disk)) {
            return null;
        }

        return Storage::disk($disk)->lastModified($path);
    }

    /**
     * List all PDF files in directory
     *
     * @param string|null $directory Directory path
     * @param string $disk Storage disk
     * @return array
     */
    public function listFiles(?string $directory = null, string $disk = 'public'): array
    {
        $files = Storage::disk($disk)->files($directory);
        
        // Filter only PDF files
        return array_filter($files, function ($file) {
            return str_ends_with(strtolower($file), '.pdf');
        });
    }
}
