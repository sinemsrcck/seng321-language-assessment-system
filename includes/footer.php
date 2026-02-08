</main>
<footer style="margin-top: 50px; text-align: center; color: var(--text-muted); padding: 20px; font-size: 0.9rem;">
    &copy;
    <?php echo date("Y"); ?> LevelUp English AI Learning Systems.
</footer>
</div>

<script>
  (function () {
    const dropdowns = document.querySelectorAll('.dropdown');
    if (!dropdowns.length) return;

    function closeAll(except) {
      dropdowns.forEach(dd => {
        if (dd !== except) dd.classList.remove('open');
      });
    }

    dropdowns.forEach(dd => {
      const btn = dd.querySelector('.dropdown-toggle');
      if (!btn) return;

      btn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const isOpen = dd.classList.contains('open');
        closeAll(dd);
        dd.classList.toggle('open', !isOpen);
      });
    });

    document.addEventListener('click', () => closeAll(null));
  })();
</script>



</body>

</html>