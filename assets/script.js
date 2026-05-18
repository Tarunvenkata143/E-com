// Simple interactivity for Nutristore

// Highlight nav link on click
document.querySelectorAll("header nav a").forEach(link => {
  link.addEventListener("click", () => {
    document.querySelectorAll("header nav a").forEach(l => l.classList.remove("active"));
    link.classList.add("active");
  });
});

// Add animation to product cards
document.querySelectorAll(".product-card").forEach(card => {
  card.addEventListener("mouseenter", () => {
    card.style.boxShadow = "0 4px 12px rgba(0,0,0,0.2)";
  });
  card.addEventListener("mouseleave", () => {
    card.style.boxShadow = "none";
  });
});
