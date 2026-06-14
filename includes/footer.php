<?php
// includes/footer.php
// Footer template for the CityCare portal.

require_once __DIR__ . '/functions.php';
?>
    </main>

    <footer>
        <div class="footer-container">
            <div class="footer-top">
                <div class="footer-logo-text">
                    <h3><?php echo t('portal_title'); ?></h3>
                    <p>Designed and deployed as a formal digital governance initiative for civic infrastructure improvement, grievance monitoring, and department workload optimization. All actions taken on this portal are audited.</p>
                </div>
                <div class="footer-contact">
                    <p class="footer-phone"><?php echo t('gov_helpline'); ?></p>
                    <p>Support Email: <a href="mailto:support@citycare.gov.in" style="color: var(--saffron);">support@citycare.gov.in</a></p>
                    <p>Address: smt s.r. patel eng. clg.</p>
                </div>
            </div>
            
            <div class="footer-bottom">
                <div>
                    <span><?php echo t('gov_copyright'); ?></span> | 
                    <span><a href="#privacy" style="color: var(--text-muted);"><?php echo t('Privacy Policy'); ?></a></span> |
                    <span><a href="#terms" style="color: var(--text-muted);"><?php echo t('Terms of Service'); ?></a></span>
                </div>
               
            </div>
            
            
        </div>
    </footer>

    <!-- JavaScript Loader -->
    <script src="/assets/js/main.js"></script>
</body>
</html>
