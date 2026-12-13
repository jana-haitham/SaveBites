(function () {
  // Make each food card clickable as a whole unit
  var cards = document.querySelectorAll('[data-food-id]');
  for (var i = 0; i < cards.length; i++) {
    (function (card) {
      card.style.cursor = 'pointer';
      card.addEventListener('click', function (e) {
        if (e.target.closest('a, button')) return;
        var id = card.getAttribute('data-food-id');
        if (id) window.location.href = 'foodDetails.php?foodId=' + id;
      });
    })(cards[i]);
  }
})();
