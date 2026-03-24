<?php
namespace app;

use think\db\exception\DataNotFoundException;
use think\db\exception\ModelNotFoundException;
use think\exception\Handle;
use think\exception\HttpException;
use think\exception\HttpResponseException;
use think\exception\ValidateException;
use think\Response;
use Throwable;

/**
 * 应用异常处理类
 */
class ExceptionHandle extends Handle
{
    /**
     * 不需要记录信息（日志）的异常类列表
     * @var array
     */
    protected $ignoreReport = [
        HttpException::class,
        HttpResponseException::class,
        ModelNotFoundException::class,
        DataNotFoundException::class,
        ValidateException::class,
    ];

    /**
     * 记录异常信息（包括日志或者其它方式记录）
     *
     * @access public
     * @param  Throwable $exception
     * @return void
     */
    public function report(Throwable $exception): void
    {
        // 使用内置的方式记录异常日志
        parent::report($exception);
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @access public
     * @param \think\Request   $request
     * @param Throwable $e
     * @return Response
     */
    public function render($request, Throwable $e): Response
    {
        // 构建友好的错误页面
        $html = $this->renderErrorPage($e);
        return response($html)->contentType('text/html')->code(500);
    }

    /**
     * 渲染错误页面
     */
    private function renderErrorPage(Throwable $e): string
    {
        $title = '系统错误';
        $message = '服务器内部错误，请稍后重试';
        
        // 根据异常类型设置不同的错误信息
        if ($e instanceof HttpException) {
            $statusCode = $e->getStatusCode();
            switch ($statusCode) {
                case 404:
                    $title = '页面不存在';
                    $message = '您访问的页面不存在或已被删除';
                    break;
                case 403:
                    $title = '访问被拒绝';
                    $message = '您没有权限访问此页面';
                    break;
                case 401:
                    $title = '未授权';
                    $message = '请先登录后再访问';
                    break;
                default:
                    $title = 'HTTP错误 ' . $statusCode;
                    $message = $e->getMessage() ?: '服务器请求错误';
            }
        } elseif ($e instanceof ModelNotFoundException || $e instanceof DataNotFoundException) {
            $title = '资源不存在';
            $message = '您请求的资源不存在';
        } elseif ($e instanceof ValidateException) {
            $title = '验证失败';
            $message = $e->getMessage() ?: '数据验证失败';
        }
        
        return '<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . htmlspecialchars($title) . '</title>
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        
        /* 简化字体定义，避免加载失败 */
        @font-face {
            font-family: "zh-cn-ys";
            src: url("https://webstatic.mihoyo.com/common/clgm-static/ys/fonts/zh-cn.ttf") format("truetype");
            font-display: swap;
        }
        
        body {
            font-family: "zh-cn-ys", -apple-system, BlinkMacSystemFont, "Segoe UI", "Microsoft YaHei", sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }
        
        .video-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: -1;
        }
        
        .container {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 40px 30px;
            max-width: 450px;
            width: 100%;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            text-align: center;
            position: relative;
            z-index: 1;
        }
        
        h1 { 
            color: #dc3545; 
            margin-bottom: 10px; 
            font-size: 28px;
            font-weight: bold;
        }
        
        .subtitle { 
            color: #666; 
            margin-bottom: 30px; 
            font-size: 16px;
        }
        
        .error-icon {
            font-size: 80px;
            margin-bottom: 20px;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        .error-message {
            background: rgba(220, 53, 69, 0.1);
            border: 2px solid #f5c6cb;
            border-radius: 12px;
            padding: 20px;
            margin: 20px 0;
            color: #721c24;
            line-height: 1.5;
        }
    </style>
</head>
<body>
    <video class="video-bg" autoplay loop muted playsinline>
        <source src="https://cdn.xcnahida.cn/api/random-video.php" type="video/mp4">
    </video>
    <div class="container">
        <div class="error-icon"><img src="https://img.dkdun.cn/v1/2026/17/392c5b4585c70b68.png" alt="错误图标" style="width: 80px; height: 80px;"></div>
        <h1>' . htmlspecialchars($title) . '</h1>
        <p class="subtitle">错误</p>
        
        <div class="error-message">
            ' . htmlspecialchars($message) . '
        </div>
    </div>
</body>
</html>';
    }
}
