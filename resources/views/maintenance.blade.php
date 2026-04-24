<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $station->name ?? '归梦商城' }} - 维护中</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            color: #374151;
        }
        .container {
            text-align: center;
            padding: 2rem;
            max-width: 480px;
        }
        .icon { font-size: 4rem; margin-bottom: 1.5rem; }
        h1 { font-size: 1.75rem; font-weight: 700; margin-bottom: 0.75rem; }
        p { color: #6b7280; line-height: 1.6; }
    </style>
</head>
<body>
    <div class="container">
        <div class="icon">🔧</div>
        <h1>{{ $station->name ?? '归梦商城' }}</h1>
        <p>网站正在维护中，请稍后再访问。</p>
    </div>
</body>
</html>
