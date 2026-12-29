document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('viewer-search');
    const empty = document.querySelector('.viewer-no-results');
    if (!input) return;

    const normalize = function (value) {
        return value
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    };

    const applyFilter = function () {
        const query = normalize(input.value.trim());
        let visible = 0;

        document.querySelectorAll('.viewer-group').forEach(function (group) {
            let groupVisible = 0;
            group.querySelectorAll('.viewer-item').forEach(function (item) {
                const haystack = normalize(item.dataset.search || item.textContent || '');
                const match = query === '' || haystack.indexOf(query) !== -1;
                item.hidden = !match;
                if (match) groupVisible += 1;
            });
            group.hidden = groupVisible === 0;
            const count = group.querySelector('.viewer-count');
            if (count) count.textContent = String(groupVisible);
            visible += groupVisible;
        });

        if (empty) empty.hidden = visible !== 0;
    };

    input.addEventListener('input', applyFilter);
    input.addEventListener('search', applyFilter);

    document.querySelectorAll('.viewer-profile-thumbnails button').forEach(function (button) {
        button.addEventListener('click', function () {
            const main = document.getElementById('viewer-profile-main-image');
            if (main) main.src = button.dataset.image;
            document.querySelectorAll('.viewer-profile-thumbnails button').forEach(function (other) {
                other.classList.toggle('is-active', other === button);
            });
        });
    });
});
