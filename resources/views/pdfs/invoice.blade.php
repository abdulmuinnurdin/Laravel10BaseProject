<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 14px;
            line-height: 1.6;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
        }
        .info {
            margin-bottom: 20px;
        }
        .info-row {
            margin-bottom: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        table th, table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        table th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .total {
            text-align: right;
            margin-top: 20px;
            font-size: 16px;
            font-weight: bold;
        }
        .footer {
            margin-top: 40px;
            text-align: center;
            font-size: 12px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>INVOICE</h1>
        <p>{{ $company_name ?? 'Nama Perusahaan' }}</p>
    </div>

    <div class="info">
        <div class="info-row"><strong>Invoice No:</strong> {{ $invoice_number ?? 'INV-001' }}</div>
        <div class="info-row"><strong>Tanggal:</strong> {{ $date ?? date('d/m/Y') }}</div>
        <div class="info-row"><strong>Kepada:</strong> {{ $customer_name ?? 'Nama Customer' }}</div>
        @if(isset($customer_address))
        <div class="info-row"><strong>Alamat:</strong> {{ $customer_address }}</div>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Deskripsi</th>
                <th>Qty</th>
                <th>Harga</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items ?? [] as $index => $item)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $item['description'] ?? '' }}</td>
                <td>{{ $item['qty'] ?? 0 }}</td>
                <td>Rp {{ number_format($item['price'] ?? 0, 0, ',', '.') }}</td>
                <td>Rp {{ number_format(($item['qty'] ?? 0) * ($item['price'] ?? 0), 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="total">
        Total: Rp {{ number_format($total ?? 0, 0, ',', '.') }}
    </div>

    <div class="footer">
        <p>Terima kasih atas kepercayaan Anda</p>
        @if(isset($footer_note))
        <p>{{ $footer_note }}</p>
        @endif
    </div>
</body>
</html>
