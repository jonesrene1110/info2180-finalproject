// Dashboard: loads contacts from api/contacts.php with fetch (AJAX) - no page refresh.
(function () {
    var rows = document.getElementById('contact-rows');
    var statusBox = document.getElementById('status');
    var buttons = document.querySelectorAll('.filter');
    var requestId = 0; // ignore out-of-order responses if the user clicks quickly

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text; // textContent = output is escaped (prevents XSS)
        return node;
    }

    function render(contacts) {
        rows.innerHTML = '';
        contacts.forEach(function (c) {
            var tr = el('tr');

            var fullName = ((c.title ? c.title + ' ' : '') + c.firstname + ' ' + c.lastname).trim();
            var nameCell = el('td', 'name');
            var nameLink = el('a', null, fullName);
          nameLink.href = 'contact_details.php?id=' + encodeURIComponent(c.id);
            nameCell.appendChild(nameLink);

            var typeCell = el('td');
            var isSales = c.type === 'Sales Lead';
            typeCell.appendChild(el('span', 'badge ' + (isSales ? 'badge-sales' : 'badge-support'), c.type));

            var viewCell = el('td');
            var viewLink = el('a', 'view', 'View');
           viewLink.href = 'contact_details.php?id=' + encodeURIComponent(c.id);
            viewCell.appendChild(viewLink);

            tr.appendChild(nameCell);
            tr.appendChild(el('td', null, c.email));
            tr.appendChild(el('td', null, c.company));
            tr.appendChild(typeCell);
            tr.appendChild(viewCell);
            rows.appendChild(tr);
        });
    }

    function load(filter) {
        var thisRequest = ++requestId;
        statusBox.textContent = 'Loading...';
        statusBox.className = 'status';

        fetch('api/contacts.php?filter=' + encodeURIComponent(filter), { credentials: 'same-origin' })
            .then(function (res) {
                if (res.status === 401) { window.location.href = 'login.php'; throw new Error('login'); }
                return res.json().then(function (data) {
                    if (!res.ok) throw new Error(data.error || 'Request failed.');
                    return data;
                });
            })
            .then(function (data) {
                if (thisRequest !== requestId) return;
                render(data.contacts);
                statusBox.textContent = data.contacts.length ? '' : 'No contacts found.';
            })
            .catch(function (err) {
                if (thisRequest !== requestId || err.message === 'login') return;
                rows.innerHTML = '';
                statusBox.textContent = err.message || 'Something went wrong.';
                statusBox.className = 'status error';
            });
    }

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            buttons.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            load(btn.getAttribute('data-filter'));
        });
    });

    load('all');
})();
