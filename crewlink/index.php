<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>CrewLink — Offline Event Coordination</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="app">

    <!-- HEADER -->

    <header class="header">
        <div class="brand">
            <h1>crewlink<span>.</span></h1>
            <p>Stay connected. Keep things running.</p>
        </div>

        <div class="connection-badge" id="connectionStatus">
            Connecting...
        </div>
    </header>

    <main class="workspace">

        <!-- SIDEBAR -->

        <aside class="sidebar glass">

            <div class="section-heading">
                <h3>My Profile</h3>

                <button type="button"
                        class="icon-btn"
                        id="editProfile">
                    Edit
                </button>
            </div>

            <div class="profile-card">
                <div class="avatar large" id="profileAvatar">
                    ?
                </div>

                <h2 id="profileName">Guest</h2>

                <p id="profileDivision">
                    Belum mengatur profil
                </p>
            </div>

            <label>My Peer Address</label>

            <div class="address-box">
                <span id="profileAddress">-</span>

                <button type="button"
                        class="icon-btn"
                        id="copyAddress">
                    Copy
                </button>
            </div>

            <hr>

            <!-- ADD PEER -->

            <h3>Add Peer</h3>

            <form id="peerForm">

                <label for="peerAddress">
                    IP & Port Teman
                </label>

                <input id="peerAddress"
                       placeholder="192.168.1.11:80"
                       required>

                <button type="submit" class="full-btn">
                    + Connect Peer
                </button>

            </form>

            <hr>

            <!-- REGISTERED CREW -->

            <div class="section-heading">
                <h3>Registered Crew</h3>
                <span class="count" id="peerCount">0</span>
            </div>

            <div id="peerList"></div>

        </aside>

        <!-- CHAT AREA -->

        <section class="chat glass">

            <div class="chat-header">

                <div class="group-avatar">C</div>

                <div>
                    <h2>Crew Coordination</h2>
                    <p>Local Network · Group Chat</p>
                </div>

            </div>

            <div id="messages" class="messages">
                <div class="empty-state">
                    Belum ada pesan.
                    Mulai koordinasi bersama crew!
                </div>
            </div>

            <!-- QUICK MESSAGES -->

            <div class="quick-section">

                <label>Quick Messages</label>

                <div class="quick-messages">

                    <button type="button"
                            data-quick="Sudah siap!">
                        ✓ Sudah siap
                    </button>

                    <button type="button"
                            data-quick="Standby.">
                        Standby
                    </button>

                    <button type="button"
                            data-quick="Butuh bantuan!">
                        Butuh bantuan
                    </button>

                    <button type="button"
                            data-quick="Tugas selesai.">
                        Tugas selesai
                    </button>

                </div>

            </div>

            <!-- MESSAGE INPUT -->

            <form id="messageForm" class="composer">

                <select id="messageType">

                    <option value="normal">
                        Normal
                    </option>

                    <option value="urgent">
                        Urgent
                    </option>

                    <option value="announcement">
                        Announcement
                    </option>

                </select>

                <input id="messageInput"
                       placeholder="Ketik pesan..."
                       maxlength="500"
                       autocomplete="off"
                       required>

                <button type="submit">
                    Kirim ➤
                </button>

            </form>

        </section>

    </main>

    <footer>
        <span id="appStatus" role="status">
            CrewLink ready.
        </span>

        <span>Peer-to-Peer · No Central Server</span>
    </footer>

</div>

<!-- WELCOME CREW / EDIT PROFILE MODAL -->

<div class="modal-overlay"
     id="profileModal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modalTitle"
     hidden>

    <div class="modal glass">

        <div class="modal-brand">crewlink.</div>

        <h2 id="modalTitle">Welcome, Crew!</h2>

        <p class="modal-description">
            Atur identitasmu sebelum mulai berkoordinasi.
        </p>

        <form id="profileForm">

            <label for="name">Nama Panitia</label>

            <input id="name"
                   placeholder="Masukkan nama kamu"
                   maxlength="50"
                   required>

            <label for="division">Divisi</label>

            <select id="division">
                <option>Acara</option>
                <option>Perlengkapan</option>
                <option>Konsumsi</option>
                <option>Dokumentasi</option>
                <option>Keamanan</option>
                <option>Humas</option>
                <option>Lainnya</option>
            </select>

            <label for="address">Your Peer Address</label>

            <input id="address"
                   placeholder="IP:Port"
                   required>

            <p class="hint">
                Alamat disarankan secara otomatis.
                Ubah jika berbeda dari IPv4 laptopmu.
            </p>

            <p id="profileError"
               class="error-text"
               role="alert"></p>

            <button type="submit"
                    class="full-btn"
                    id="profileSubmit">
                Join Crew ➤
            </button>

            <button type="button"
                    class="cancel-btn"
                    id="cancelProfile"
                    hidden>
                Batal
            </button>

        </form>

    </div>

</div>

<script src="assets/js/app.js"></script>

</body>
</html>