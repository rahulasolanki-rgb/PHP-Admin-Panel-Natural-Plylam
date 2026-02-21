<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Natural Plylam Admin Panel</title>
  <base href="<?= BASE_PATH === "" ? '/' : BASE_PATH . '/' ?>" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="icon" type="image/x-icon" href="<?= BASE_PATH ?>/favicon.ico" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet" />
  <style>
    :root {
      --color-primary: 79, 70, 229; /* Vibrant Indigo */
      --color-surface-dark: 17, 24, 39;
      --color-surface-dark-elevated: 30, 41, 59;
    }
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

    /* Slightly darker input borders for better field visibility. */
    input[type="text"],
    input[type="email"],
    input[type="password"],
    input[type="number"],
    input[type="date"],
    input[type="search"],
    select,
    textarea {
      border-color: #9ca3af !important;
    }

    .dark input[type="text"],
    .dark input[type="email"],
    .dark input[type="password"],
    .dark input[type="number"],
    .dark input[type="date"],
    .dark input[type="search"],
    .dark select,
    .dark textarea {
      border-color: #4b5563 !important;
      background-color: #111827 !important;
      color: #e5e7eb !important;
    }

    .dark input::placeholder,
    .dark textarea::placeholder {
      color: #9ca3af;
    }

    .dark body {
      background-color: rgb(var(--color-surface-dark));
      color: #e5e7eb;
    }

    .dark .dark-surface {
      background-color: rgb(var(--color-surface-dark-elevated)) !important;
      border-color: #334155 !important;
    }

    .dark .dark-surface-soft {
      background-color: #0f172a !important;
      border-color: #334155 !important;
    }

    /* Layout guardrails: keep sidebar/top-level shell stable even if responsive utility classes don't apply. */
    #sidebar {
      position: fixed;
      top: 0;
      bottom: 0;
      left: 0;
      width: 18rem;
      max-width: 100vw;
    }

    @media (max-width: 1023px) {
      #main-content {
        margin-left: 0 !important;
      }
    }

    @media (min-width: 1024px) {
      #sidebar {
        transform: translateX(0) !important;
      }

      #main-content {
        margin-left: 18rem !important;
      }

      #open-sidebar-btn,
      #close-sidebar-btn,
      #backdrop,
      #bottom-nav {
        display: none !important;
      }
    }
  </style>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    // On page load or when changing themes, best to add inline in `head` to avoid FOUC
    if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
      document.documentElement.classList.add('dark');
    } else {
      document.documentElement.classList.remove('dark');
    }

    // Define Tailwind config
    tailwind.config = {
        darkMode: 'class',
        theme: {
            extend: {
                colors: {
                    "primary": "#4f46e5",
                    "background-light": "#f6f6f8",
                },
                fontFamily: {
                    "display": ["Inter", "sans-serif"]
                },
                borderRadius: {"DEFAULT": "0.25rem", "lg": "0.5rem", "xl": "0.75rem", "full": "9999px"},
            },
        },
    }
  </script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js" integrity="sha512-BNaRQnYJYiPSqHHDb58B0yaPfCu+Wgds8Gp/gU33kqBtgNS4tSPHuGibyoeqMV/TJlSKda6FXzoEyYGjTe+vXA==" crossorigin="anonymous" referrerpolicy="no-referrer" defer></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js" integrity="sha512-qZvrmS2ekKPF2mSznTQsxqPgnpkI4DNTlrdUmTzrDgektczlKNRRhy5X5AAOnx5S09ydFYWWNSfcEqDTTHgtNA==" crossorigin="anonymous" referrerpolicy="no-referrer" defer></script>
</head>
<body class="bg-background-light font-display text-gray-900 antialiased overflow-x-hidden dark:bg-gray-950 dark:text-gray-200">
