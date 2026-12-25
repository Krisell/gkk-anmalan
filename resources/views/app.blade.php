<!doctype html>
<html lang="sv">
<head>
    @include('partials.head', ['head' => $page['props']['head']])
    @vite(['resources/css/main.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 h-full min-h-full">
@inertia

<script src="https://www.gstatic.com/firebasejs/7.22.0/firebase-app.js"></script>
<script src="https://www.gstatic.com/firebasejs/7.22.0/firebase-auth.js"></script>
<script src="https://www.gstatic.com/firebasejs/7.22.0/firebase-analytics.js"></script>
<script src="https://www.gstatic.com/firebasejs/7.22.0/firebase-storage.js"></script>
</body>
</html>
