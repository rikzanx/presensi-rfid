<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login Admin — Sistem Presensi RFID</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
      min-height: 100vh;
    }
    .login-card {
      border: none;
      border-radius: 0.9rem;
      box-shadow: 0 1rem 2.5rem rgba(0, 0, 0, 0.2);
    }
  </style>
</head>
<body class="d-flex align-items-center justify-content-center p-3">
  <div class="card login-card w-100" style="max-width: 420px;">
    <div class="card-body p-4 p-md-5">
      <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-circle mb-3" style="width: 64px; height: 64px;">
          <i class="bi bi-credit-card-2-front-fill fs-2"></i>
        </div>
        <h4 class="fw-bold mb-1">Presensi RFID</h4>
        <p class="text-muted small mb-0">Masuk sebagai Admin / Operator</p>
      </div>

      @if ($errors->any())
        <div class="alert alert-danger py-2 small" role="alert">
          <i class="bi bi-exclamation-circle me-1"></i> {{ $errors->first() }}
        </div>
      @endif

      <form method="POST" action="{{ route('login.attempt') }}">
        @csrf
        <div class="mb-3">
          <label for="email" class="form-label small fw-semibold">Email</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input
              type="email"
              class="form-control"
              id="email"
              name="email"
              value="{{ old('email') }}"
              placeholder="admin@presensi.local"
              required
              autofocus
            >
          </div>
        </div>

        <div class="mb-3">
          <label for="password" class="form-label small fw-semibold">Password</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input
              type="password"
              class="form-control"
              id="password"
              name="password"
              placeholder="••••••••"
              required
            >
          </div>
        </div>

        <div class="mb-4 form-check">
          <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1">
          <label class="form-check-label small" for="remember">Ingat saya</label>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
          <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
        </button>
      </form>
    </div>
  </div>
</body>
</html>
