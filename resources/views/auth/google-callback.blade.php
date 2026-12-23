{{-- Google sends the visitor here with the answer after the # in the address, which only the browser can read. --}}
<!doctype html>
<html lang="sv">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Loggar in – Göteborg Kraftsportklubb</title>
</head>
<body>
<form id="sign-in" method="POST" action="/auth/google">
    @csrf
    <input type="hidden" name="idToken">
</form>
<script>
  const form = document.getElementById('sign-in')
  form.elements.idToken.value = new URLSearchParams(window.location.hash.slice(1)).get('id_token') ?? ''
  // The answer should not stay in the browser's history.
  window.history.replaceState(null, '', window.location.pathname)
  form.submit()
</script>
</body>
</html>
