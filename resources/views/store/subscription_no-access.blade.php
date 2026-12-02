<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Subscription Alert</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f2f2;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .alert-box {
            background-color: #fff8e1;
            border: 1px solid #ffcc00;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0px 0px 15px rgba(0,0,0,0.1);
            text-align: center;
            width: 400px;
        }

        .alert-box h2 {
            color: #e65100;
            margin-bottom: 15px;
        }

        .alert-box p {
            font-size: 16px;
            color: #333;
        }

        .alert-box a.btn {
            margin-top: 20px;
            display: inline-block;
            padding: 10px 20px;
            background-color: #ffc107;
            color: #000;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }

        .alert-box a.btn:hover {
            background-color: #e0a800;
        }
    </style>
</head>
<body>
    <div class="alert-box">
        <h2>Notice</h2>
        <p>{{ $store->description }}</p>
    </div>
    <script>
      
    </script>

</body>
</html>


