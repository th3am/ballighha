<script>
    try {
        if (localStorage.getItem('wha_story_theme') === 'dark') {
            document.documentElement.classList.add('dark');
            document.querySelector('meta[name="theme-color"]').content = '#101916';
        }
    } catch (error) {
        // Storage can be unavailable in private or restricted browser contexts.
    }
</script>
