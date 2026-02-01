# PDF Service - Dokumentasi Penggunaan

Service untuk generate, store, dan manage PDF menggunakan Laravel DomPDF.

## Features

- ✅ Generate PDF dari template Blade
- ✅ Store PDF ke berbagai storage disk (public, local, s3, dll)
- ✅ Check file existence
- ✅ Get file info (size, last modified, URL)
- ✅ Download & stream PDF
- ✅ List files dalam directory
- ✅ Delete PDF files

## Installation

Package `barryvdh/laravel-dompdf` sudah terinstall di project ini.

## Service Methods

### 1. Generate PDF

```php
$pdfService = new PdfService();

$pdf = $pdfService->generate(
    template: 'pdfs.invoice',
    data: ['invoice_number' => 'INV-001'],
    options: ['orientation' => 'portrait'] // atau 'landscape'
);
```

### 2. Store PDF

```php
$result = $pdfService->store(
    template: 'pdfs.invoice',
    data: $invoiceData,
    filename: 'invoice-001.pdf',
    disk: 'public',        // 'public', 'local', 's3', dll
    directory: 'invoices', // optional
    options: ['orientation' => 'portrait']
);

// Return:
// [
//     'path' => 'invoices/invoice-001.pdf',
//     'disk' => 'public',
//     'url' => 'http://localhost/storage/invoices/invoice-001.pdf',
//     'full_path' => '/path/to/storage/app/public/invoices/invoice-001.pdf'
// ]
```

### 3. Check File Exists

```php
$exists = $pdfService->exists('invoices/invoice-001.pdf', 'public');
// Returns: true/false
```

### 4. Get File Info

```php
// Get file content
$content = $pdfService->get('invoices/invoice-001.pdf', 'public');

// Get file size
$size = $pdfService->getSize('invoices/invoice-001.pdf', 'public');

// Get last modified timestamp
$lastModified = $pdfService->getLastModified('invoices/invoice-001.pdf', 'public');

// Get public URL
$url = $pdfService->getUrl('invoices/invoice-001.pdf', 'public');
```

### 5. Download PDF

```php
return $pdfService->download('pdfs.invoice', $data, 'invoice.pdf');
```

### 6. Stream PDF (View in Browser)

```php
return $pdfService->stream('pdfs.invoice', $data);
```

### 7. List Files

```php
$files = $pdfService->listFiles('invoices', 'public');
// Returns: ['invoices/file1.pdf', 'invoices/file2.pdf']
```

### 8. Delete File

```php
$deleted = $pdfService->delete('invoices/invoice-001.pdf', 'public');
// Returns: true/false
```

## Contoh Penggunaan di Controller

### Dependency Injection

```php
use App\Services\PdfService;

class InvoiceController extends Controller
{
    protected $pdfService;

    public function __construct(PdfService $pdfService)
    {
        $this->pdfService = $pdfService;
    }

    public function generateInvoice($id)
    {
        $invoice = Invoice::findOrFail($id);
        
        $data = [
            'invoice_number' => $invoice->number,
            'date' => $invoice->date,
            'customer_name' => $invoice->customer->name,
            'items' => $invoice->items,
            'total' => $invoice->total
        ];

        // Store to public storage
        $result = $this->pdfService->store(
            template: 'pdfs.invoice',
            data: $data,
            filename: "invoice-{$invoice->number}.pdf",
            disk: 'public',
            directory: 'invoices/' . date('Y/m')
        );

        // Save path to database
        $invoice->update(['pdf_path' => $result['path']]);

        return response()->json($result);
    }
}
```

## Routes Example

Tambahkan di `routes/web.php` atau `routes/api.php`:

```php
use App\Http\Controllers\PdfController;

// View PDF in browser
Route::get('/pdf/invoice/view', [PdfController::class, 'viewInvoice']);

// Download PDF
Route::get('/pdf/invoice/download', [PdfController::class, 'downloadInvoice']);

// Store PDF
Route::post('/pdf/invoice/store', [PdfController::class, 'storeInvoice']);

// Store to custom disk
Route::post('/pdf/store-custom', [PdfController::class, 'storeToCustomDisk']);

// Check file
Route::post('/pdf/check', [PdfController::class, 'checkFile']);

// List files
Route::get('/pdf/list', [PdfController::class, 'listFiles']);

// Delete file
Route::delete('/pdf/delete', [PdfController::class, 'deleteFile']);
```

## Storage Disk Configuration

Edit `config/filesystems.php` untuk mengatur storage disk:

```php
'disks' => [
    'public' => [
        'driver' => 'local',
        'root' => storage_path('app/public'),
        'url' => env('APP_URL').'/storage',
        'visibility' => 'public',
    ],

    'local' => [
        'driver' => 'local',
        'root' => storage_path('app'),
    ],

    's3' => [
        'driver' => 's3',
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION'),
        'bucket' => env('AWS_BUCKET'),
    ],
],
```

## Template Example

Template disimpan di `resources/views/pdfs/invoice.blade.php`.

Untuk membuat template baru:

1. Buat file di `resources/views/pdfs/`
2. Gunakan HTML & CSS inline
3. Pass data via array

```blade
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial; }
        .header { text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $title }}</h1>
        <p>{{ $description }}</p>
    </div>
</body>
</html>
```

## Testing

### Via Browser
- `http://localhost/pdf/invoice/view` - Lihat PDF
- `http://localhost/pdf/invoice/download` - Download PDF

### Via API
```bash
# Store PDF
curl -X POST http://localhost/api/pdf/invoice/store

# Store to custom disk
curl -X POST http://localhost/api/pdf/store-custom \
  -H "Content-Type: application/json" \
  -d '{"disk":"local","directory":"test-pdfs"}'

# Check file
curl -X POST http://localhost/api/pdf/check \
  -H "Content-Type: application/json" \
  -d '{"path":"invoices/2026/invoice-2026-001.pdf","disk":"public"}'

# List files
curl "http://localhost/api/pdf/list?directory=invoices/2026&disk=public"

# Delete file
curl -X DELETE http://localhost/api/pdf/delete \
  -H "Content-Type: application/json" \
  -d '{"path":"invoices/2026/invoice-2026-001.pdf","disk":"public"}'
```

## Tips

1. **Storage Link**: Jangan lupa jalankan `php artisan storage:link` untuk membuat symbolic link ke public storage.

2. **File Permissions**: Pastikan folder `storage/app/public` memiliki permission yang benar.

3. **Custom Disk**: Untuk menggunakan S3 atau cloud storage lain, install driver yang sesuai dan konfigurasikan di `.env`.

4. **PDF Options**: 
   - Orientation: `portrait` atau `landscape`
   - Paper: `a4`, `letter`, `legal`, dll

5. **Memory Limit**: Untuk PDF yang besar, tingkatkan `memory_limit` di `php.ini`.

## Error Handling

Service sudah dilengkapi exception handling:

```php
try {
    $result = $pdfService->store(...);
} catch (\Exception $e) {
    Log::error('PDF generation failed: ' . $e->getMessage());
    return response()->json(['error' => 'Failed to generate PDF'], 500);
}
```
