<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Database Error - AMSB Training Evaluation</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #0a0c12;
            color: #ffffff;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .error-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid #ff9f43;
            border-radius: 12px;
            padding: 40px;
            max-width: 500px;
            text-align: center;
            box-shadow: 0 0 30px rgba(255, 159, 67, 0.2);
        }
        .error-icon {
            font-size: 4rem;
            color: #ff9f43;
            margin-bottom: 20px;
        }
        .btn-retry {
            background-color: #ff9f43;
            color: #000;
            font-weight: bold;
            border: none;
            padding: 10px 30px;
            border-radius: 6px;
            transition: all 0.3s;
        }
        .btn-retry:hover {
            background-color: #ffb366;
            box-shadow: 0 0 15px rgba(255, 159, 67, 0.5);
            color: #000;
        }
        .debug-info {
            background: rgba(0,0,0,0.3);
            color: #e74c3c;
            font-family: monospace;
            font-size: 11px;
            padding: 10px;
            border-radius: 4px;
            margin-top: 20px;
            text-align: left;
            word-break: break-all;
        }
    </style>
</head>
<body>
    <div class="error-card">
        <i class="bi bi-database-exclamation error-icon"></i>
        <h2 class="mb-3">Connection Failed</h2>
        <p class="mb-4 text-muted">{{ $message }}</p>
        
        <a href="javascript:location.reload()" class="btn btn-retry mb-3">
            <i class="bi bi-arrow-clockwise mr-2"></i>RETRY CONNECTION
        </a>
        
        <p class="small text-muted mb-0">Please ensure your Database Service is started.</p>
        
        @if($error)
        <div class="debug-info">
            <strong>DEBUG:</strong><br>
            {{ $error }}
        </div>
        @endif
    </div>
</body>
</html>
