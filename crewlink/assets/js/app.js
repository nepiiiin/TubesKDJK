const API = 'api/index.php?action=';
const $ = id => document.getElementById(id);

let myProfile = {};
let polling = false;
let flushing = false;
let lastRender = '';

/* API REQUEST */

async function request(action, data = null) {
    const options = data === null
        ? { cache: 'no-store' }
        : {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        };

    const response = await fetch(API + action, options);
    const result = await response.json();

    if (!response.ok || !result.success) {
        throw new Error(
            result.error || 'Terjadi kesalahan.'
        );
    }

    return result;
}

function status(text) {
    $('appStatus').textContent = text;
}

/* MY PROFILE */

function renderProfile() {
    $('profileName').textContent =
        myProfile.name || 'Guest';

    $('profileDivision').textContent =
        myProfile.division
            ? 'Divisi ' + myProfile.division
            : 'Belum mengatur profil';

    $('profileAvatar').textContent =
        myProfile.name
            ? myProfile.name[0].toUpperCase()
            : '?';

    $('profileAddress').textContent =
        (myProfile.address || '-').replace('http://', '');
}

/* WELCOME CREW MODAL */

async function openProfile(edit = false) {
    $('profileModal').hidden = false;

    $('modalTitle').textContent = edit
        ? 'Edit Profile'
        : 'Welcome, Crew!';

    $('profileSubmit').textContent = edit
        ? 'Save Changes'
        : 'Join Crew ➤';

    $('cancelProfile').hidden = !edit;
    $('profileError').textContent = '';

    $('name').value = myProfile.name || '';
    $('division').value = myProfile.division || 'Acara';

    $('address').value =
        (myProfile.address || '').replace('http://', '');

    if (!myProfile.address) {
        try {
            const result = await request('device');

            $('address').value =
                result.address.replace('http://', '');

        } catch (error) {
            $('profileError').textContent =
                'Masukkan IPv4 dan port secara manual.';
        }
    }

    $('name').focus();
}

function closeProfile() {
    $('profileModal').hidden = true;
}

$('editProfile').addEventListener('click', () => {
    openProfile(Boolean(myProfile.id));
});

$('cancelProfile').addEventListener('click', closeProfile);

/* SAVE PROFILE */

$('profileForm').addEventListener('submit', async event => {
    event.preventDefault();

    const button = $('profileSubmit');

    button.disabled = true;

    $('profileError').textContent = '';

    try {
        const result = await request('profile', {
            name: $('name').value.trim(),
            division: $('division').value,
            address: $('address').value.trim()
        });

        myProfile = result.profile;

        renderProfile();

        closeProfile();

        status('Profil berhasil disimpan.');

        await refresh();

    } catch (error) {
        $('profileError').textContent = error.message;

    } finally {
        button.disabled = false;
    }
});

/* COPY PEER ADDRESS */

$('copyAddress').addEventListener('click', async () => {
    if (!myProfile.address) {
        status('Buat profil terlebih dahulu.');
        return;
    }

    const address =
        myProfile.address.replace('http://', '');

    try {
        await navigator.clipboard.writeText(address);

        status('Peer address berhasil disalin.');

    } catch (error) {
        window.prompt('Salin alamat peer berikut:', address);
    }
});

/* ADD PEER */

$('peerForm').addEventListener('submit', async event => {
    event.preventDefault();

    const button = event.currentTarget.querySelector('button');

    button.disabled = true;

    try {
        const result = await request('add_peer', {
            address: $('peerAddress').value.trim()
        });

        $('peerAddress').value = '';

        status('Terhubung dengan ' + result.peer.name);

        await refresh();

    } catch (error) {
        status(error.message);

    } finally {
        button.disabled = false;
    }
});

/* REGISTERED CREW */

function renderPeers(peers) {
    const container = $('peerList');

    container.replaceChildren();

    $('peerCount').textContent = peers.length;

    if (!peers.length) {
        const empty = document.createElement('p');

        empty.className = 'hint';

        empty.textContent =
            'Belum ada peer. Tambahkan IP temanmu.';

        container.appendChild(empty);

        return;
    }

    peers.forEach(peer => {
        const item = document.createElement('div');
        item.className = 'peer-item';

        const avatar = document.createElement('div');
        avatar.className = 'avatar';

        avatar.textContent =
            peer.name[0].toUpperCase();

        const info = document.createElement('div');
        info.className = 'peer-info';

        const name = document.createElement('strong');
        name.textContent = peer.name;

        const division = document.createElement('small');
        division.textContent = peer.division;

        const address = document.createElement('small');

        address.textContent =
            peer.address.replace('http://', '');

        info.append(name, division, address);

        item.append(avatar, info);

        container.appendChild(item);
    });
}

/* SEND MESSAGE */

async function sendMessage(message, type = 'normal') {
    if (!myProfile.id) {
        throw new Error('Buat profil terlebih dahulu.');
    }

    if (!message.trim()) return;

    await request('send', {
        message: message.trim(),
        type
    });

    status('Pesan disimpan dan masuk antrean.');

    await refresh();

    flush();
}

$('messageForm').addEventListener('submit', async event => {
    event.preventDefault();

    const button = event.currentTarget.querySelector('button');

    button.disabled = true;

    try {
        await sendMessage(
            $('messageInput').value,
            $('messageType').value
        );

        $('messageInput').value = '';
        $('messageType').value = 'normal';

        $('messageInput').focus();

    } catch (error) {
        status(error.message);

    } finally {
        button.disabled = false;
    }
});

/* QUICK MESSAGES */

document.querySelectorAll('[data-quick]').forEach(button => {
    button.addEventListener('click', async () => {
        button.disabled = true;

        try {
            const text = button.dataset.quick;

            const type = text === 'Butuh bantuan!'
                ? 'urgent'
                : 'normal';

            await sendMessage(text, type);

        } catch (error) {
            status(error.message);

        } finally {
            button.disabled = false;
        }
    });
});

/* DISPLAY MESSAGES */

function renderMessages(messages) {
    const signature = JSON.stringify([
        myProfile.id,
        messages
    ]);

    if (signature === lastRender) return;

    lastRender = signature;

    const container = $('messages');

    container.replaceChildren();

    if (!messages.length) {
        const empty = document.createElement('div');

        empty.className = 'empty-state';

        empty.textContent =
            'Belum ada pesan. Mulai koordinasi bersama crew!';

        container.appendChild(empty);

        return;
    }

    messages.forEach(message => {
        const item = document.createElement('div');

        item.className = 'message ' + message.type;

        const own = message.sender_id === myProfile.id;

        if (own) item.classList.add('own');

        const meta = document.createElement('div');

        meta.className = 'message-meta';

        const time = new Date(message.timestamp)
            .toLocaleTimeString('id-ID', {
                hour: '2-digit',
                minute: '2-digit'
            });

        meta.textContent =
            (own ? 'You' : message.sender) +
            ' · ' + message.division +
            ' · ' + time;

        const bubble = document.createElement('div');

        bubble.className = 'bubble';

        if (message.type !== 'normal') {
            const label = document.createElement('span');

            label.className = 'type-label';

            label.textContent =
                message.type === 'urgent'
                    ? 'URGENT MESSAGE'
                    : 'ANNOUNCEMENT';

            bubble.appendChild(label);
        }

        const text = document.createElement('div');

        text.textContent = message.message;

        bubble.appendChild(text);

        item.append(meta, bubble);

        container.appendChild(item);
    });

    container.scrollTop = container.scrollHeight;
}

/* REFRESH DATA */

function applyState(data) {
    myProfile = data.profile;

    renderProfile();

    renderPeers(data.peers);

    renderMessages(data.messages);

    $('connectionStatus').textContent =
        '● Local server active | ' +
        data.peers.length +
        ' registered';

    if (data.pending > 0) {
        $('connectionStatus').textContent +=
            ' | ' + data.pending + ' pending';
    }
}

async function refresh() {
    if (polling) return;

    polling = true;

    try {
        const data = await request('state');

        applyState(data);

        if (!myProfile.id && $('profileModal').hidden) {
            await openProfile(false);
        }

    } catch (error) {
        $('connectionStatus').textContent =
            'Local server unavailable';

    } finally {
        polling = false;
    }
}

/* PROCESS OUTBOX */

async function flush() {
    if (flushing || !myProfile.id) return;

    flushing = true;

    try {
        await request('flush', {});

    } catch (error) {
        console.log(error.message);

    } finally {
        flushing = false;
    }
}

/* INITIALIZATION */

refresh();

// Interval sedikit berbeda pada setiap browser,
// untuk mengurangi request bersamaan saat testing.
setInterval(refresh, 1000);

setInterval(
    flush,
    1100 + Math.floor(Math.random() * 600)
);