/* live-search.js - results update as the user types, without reloading the page.
   Without JavaScript, the form still works as a normal full-page search. */
document.addEventListener('DOMContentLoaded', function () {

    var form    = document.getElementById('searchForm');
    var input   = document.getElementById('q');
    var results = document.getElementById('results');
    var status  = document.getElementById('search-status');
    if (!form || !input || !results || !status) { return; }

    var DELAY_MS   = 300;                 // wait this long after the last keystroke
    var timer      = null;
    var controller = null;                // lets us cancel a request still in flight

    // Small helper: create an element whose content is always plain text
    function el(tag, text, className) {
        var node = document.createElement(tag);
        if (text !== undefined && text !== null) { node.textContent = text; }
        if (className) { node.className = className; }
        return node;
    }

    function renderUsers(users) {
        var fragment = document.createDocumentFragment();
        fragment.appendChild(el('h3', 'Users (' + users.length + ')'));

        if (users.length === 0) {
            fragment.appendChild(el('p', 'No users found.'));
            return fragment;
        }

        var list = el('ul', null, 'user-list');
        users.forEach(function (u) {
            var row = el('li', null, 'user-row');

            if (u.image) {
                var img = el('img', null, 'avatar-sm');
                img.src = u.image;
                img.alt = '';
                row.appendChild(img);
            } else {
                row.appendChild(el('span', Array.from(u.name)[0].toUpperCase(), 'avatar-sm'));
            }

            var link = el('a', u.name);
            link.href = u.me ? 'profile.php' : 'view_profile.php?id=' + encodeURIComponent(u.id);
            row.appendChild(link);
            if (u.me) { row.appendChild(el('span', ' (you)')); }

            list.appendChild(row);
        });
        fragment.appendChild(list);
        return fragment;
    }

    function renderEvents(events) {
        var fragment = document.createDocumentFragment();
        fragment.appendChild(el('h3', 'Events (' + events.length + ')'));

        if (events.length === 0) {
            fragment.appendChild(el('p', 'No events found.'));
            return fragment;
        }

        var list = el('ul');
        events.forEach(function (e) {
            var item = el('li');
            item.appendChild(el('strong', e.title));
            item.appendChild(document.createElement('br'));
            item.appendChild(document.createTextNode('Location: ' + e.location));
            item.appendChild(document.createElement('br'));
            item.appendChild(document.createTextNode('Date: ' + e.date + (e.past ? ' (past event)' : '')));
            item.appendChild(document.createElement('br'));
            item.appendChild(document.createTextNode('Created by: ' + e.creator));
            list.appendChild(item);
        });
        fragment.appendChild(list);
        return fragment;
    }

    function render(data) {
        results.textContent = '';                         // clear the old results
        if (data === null) {
            results.appendChild(el('p', 'Type a name, event title, or location to search.'));
            return;
        }
        results.appendChild(renderUsers(data.users));
        results.appendChild(renderEvents(data.events));
    }

    function search(q) {
        if (controller) { controller.abort(); }           // cancel the previous request
        controller = new AbortController();
        status.textContent = 'Searching…';

        fetch('search_api.php?q=' + encodeURIComponent(q), {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
            signal: controller.signal
        })
        .then(function (response) {
            if (response.status === 401) { throw new Error('session'); }
            if (!response.ok)            { throw new Error('server'); }
            return response.json();
        })
        .then(function (data) {
            render(data);
            status.textContent = '';
        })
        .catch(function (error) {
            if (error.name === 'AbortError') { return; }  // we cancelled it on purpose
            status.textContent = (error.message === 'session')
                ? 'Your session has expired. Please log in again.'
                : 'Something went wrong. Please try again.';
        });
    }

    function update() {
        var q = input.value.trim();

        // Keep the address bar in step, so a refresh or bookmark keeps the search
        history.replaceState(null, '', q === '' ? 'search.php' : 'search.php?q=' + encodeURIComponent(q));

        if (q === '') {
            if (controller) { controller.abort(); }
            status.textContent = '';
            render(null);
            return;
        }
        search(q);
    }

    // Typing: wait for a pause before searching
    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(update, DELAY_MS);
    });

    // Pressing Enter: search straight away, without reloading the page
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        clearTimeout(timer);
        update();
    });
});