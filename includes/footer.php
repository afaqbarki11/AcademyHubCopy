    </main>
</div>

<script>
function toggleDropdown(element) {
    element.parentElement.classList.toggle("active");
}

function toggleNotifications(button) {
    var panel = document.getElementById('notificationPanel');
    var isOpen = button.getAttribute('aria-expanded') === 'true';
    button.setAttribute('aria-expanded', String(!isOpen));
    panel.hidden = isOpen;
}

document.addEventListener('click', function (event) {
    var center = document.querySelector('.notification-center');
    if (center && !center.contains(event.target)) {
        var button = center.querySelector('.notification-toggle');
        var panel = center.querySelector('.notification-panel');
        button.setAttribute('aria-expanded', 'false');
        panel.hidden = true;
    }
});

document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
        var button = document.querySelector('.notification-toggle');
        var panel = document.querySelector('.notification-panel');
        if (button && panel) {
            button.setAttribute('aria-expanded', 'false');
            panel.hidden = true;
            button.focus();
        }
    }
});
</script>
</body>
</html>
