<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>About Us | E-Grocery</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-green-50 text-gray-800 font-sans">

  <!-- Navbar -->
  <nav class="bg-green-700 p-4 text-white flex justify-between items-center">
    <h1 class="text-2xl font-bold">E-Grocery</h1>
    <div class="space-x-4">
      <a href="index.php" class="hover:underline">Home</a>
      <a href="categories.php" class="hover:underline">Categories</a>
      <a href="cart.php" class="hover:underline">My Cart</a>
      <a href="about.php" class="underline font-semibold">About Us</a>
    </div>
  </nav>

  <!-- About Section -->
  <section class="max-w-4xl mx-auto mt-10 bg-white shadow-md rounded-xl p-8">
    <h2 class="text-3xl font-bold text-green-700 mb-4">About Us</h2>
    <p class="mb-4 text-lg">
      Welcome to <span class="font-semibold text-green-600">E-Grocery</span>, your one-stop online platform for hassle-free and personalized grocery shopping!
    </p>
    <p class="mb-4">
      We are a passionate team of four B.Tech students who developed this platform as part of our Full Stack Development project. Our mission? To solve a real-world problem that many grocery shoppers face—missing out on exciting offers and personalized deals due to outdated or inefficient systems.
    </p>
    <div class="bg-green-100 border-l-4 border-green-500 p-4 mb-4">
      <strong>Problem Statement:</strong><br>
      "Grocery shoppers often miss out on personalized deals and offers due to inefficient systems. This results in a less engaging experience and lost opportunities for savings. A platform is required to highlight competitive offers, simplify navigation, and improve the overall user experience."
    </div>
    <p class="mb-4">
      With <span class="font-semibold text-green-600">E-Grocery</span>, we aim to:
    </p>
    <ul class="list-disc list-inside mb-4">
      <li>Highlight the best and most relevant offers just for you</li>
      <li>Make navigation effortless and intuitive</li>
      <li>Deliver a seamless, secure, and fair shopping experience</li>
    </ul>
    <p class="mb-4">
      Every feature of our site is crafted with the user in mind—from the vibrant design to simplified filtering, wishlist management, and a smooth checkout process. We're committed to making online grocery shopping smarter, safer, and more rewarding.
    </p>
    <p class="text-green-700 font-medium">
      Thank you for visiting E-Grocery—where savings meet simplicity!
    </p>
  </section>

  <!-- Footer -->
  <footer class="bg-green-700 text-white text-center p-4 mt-10">
    &copy; <?php echo date("Y"); ?> E-Grocery. All rights reserved.
  </footer>

</body>
</html>
