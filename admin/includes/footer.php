        </main>

        <footer class="admin-footer">
            <p><strong>ZAD | زاد</strong> — لوحة إدارة المحتوى التعليمي</p>
            <p>جميع الحقوق محفوظة © <?= date('Y') ?></p>
        </footer>

    </div>

</div>

<dialog class="admin-dialog" id="admin-confirm-dialog" aria-labelledby="admin-confirm-title">
    <form method="dialog" class="admin-dialog__form">

        <div class="admin-dialog__icon">
            <?= admin_icon('warning', 24) ?>
        </div>

        <h2 id="admin-confirm-title">تأكيد الإجراء</h2>
        <p id="admin-confirm-message">هل أنت متأكد من تنفيذ هذا الإجراء؟</p>

        <div class="admin-dialog__actions">
            <button type="submit" value="cancel" class="btn btn--ghost">إلغاء</button>
            <button type="submit" value="confirm" class="btn btn--danger">تأكيد</button>
        </div>

    </form>
</dialog>

<script src="../assets/js/admin.js?v=4" defer></script>
</body>
</html>
