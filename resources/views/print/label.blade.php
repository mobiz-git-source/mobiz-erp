<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Label</title>
</head>
<body>
    <div style="text-align: center;">
        <img src="data:image/png;base64,{{ $barcodeImage }}" alt="Barcode">
        <p>{{ $barcode }}</p>
        <p>Product Name: Chocolate Almond</p>
        <p>Prod Date: 2024-01-10</p>
        <p>Exp Date: 2025-01-10</p>
        <p>Batch No: 1234A</p>
    </div>
</body>
<script>
    window.onload = function() {
        window.print();
    };
</script>
</html>
