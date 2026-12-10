    </div> <!-- End .admin-content-body -->
</div> <!-- End .admin-main-wrapper -->
</div> <!-- End .admin-layout -->

<!-- jQuery -->
<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.12.4/jquery.min.js"></script>
<!-- Bootstrap JS -->
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    // 1. Sidebar Toggle for Mobile
    document.addEventListener('DOMContentLoaded', function() {
        const menuToggleBtn = document.getElementById('menuToggleBtn');
        const adminSidebar = document.getElementById('adminSidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        if (menuToggleBtn && adminSidebar && sidebarOverlay) {
            menuToggleBtn.addEventListener('click', function() {
                adminSidebar.classList.toggle('open');
                sidebarOverlay.classList.toggle('show');
            });

            sidebarOverlay.addEventListener('click', function() {
                adminSidebar.classList.remove('open');
                sidebarOverlay.classList.remove('show');
            });
        }

        // 2. Real-time Digital Clock in Indonesian format
        function updateClock() {
            const clockElement = document.getElementById('digitalClock');
            if (!clockElement) return;

            const now = new Date();
            
            // Days in Indonesian
            const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            const dayName = days[now.getDay()];
            
            // Months in Indonesian
            const months = [
                'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ];
            const monthName = months[now.getMonth()];
            
            const date = now.getDate();
            const year = now.getFullYear();
            
            // Time formatting
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            
            clockElement.innerText = `${dayName}, ${date} ${monthName} ${year} | ${hours}:${minutes}:${seconds} WIB`;
        }

        updateClock();
        setInterval(updateClock, 1000);
    });
</script>
</body>
</html>
