import Alpine from '@alpinejs/csp';

/** Records that WhatsApp was opened. keepalive lets it finish even if the page is left. */
function logWhatsapp(url, phone, message) {
    fetch(url, {
        method: 'POST',
        keepalive: true,
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify({ phone, message }),
    });
}

/** Call, WhatsApp and meeting dialogs of a lead or customer page. */
Alpine.data('communication', () => ({
    book: {},
    phone: '',

    init() {
        this.book = JSON.parse(this.$root.dataset.book || '{}');

        // Reopen a dialog after a validation error.
        this.$nextTick(() => {
            if (this.$root.dataset.openCall) this.showCall(this.$root.dataset.openCall);
            if (this.$root.dataset.openMeeting === '1') this.openMeeting();
        });
    },

    // The tel: link is followed as well; the form waits behind the phone app.
    callPhone(event) { this.showCall(event.currentTarget.dataset.phone); },

    showCall(phone) {
        this.$refs.callPhone.value = phone;
        this.$refs.callLabel.textContent = `${this.book[phone]?.name ?? ''} ${phone}`;
        this.$refs.callDialog.showModal();
    },

    openWhatsapp(event) {
        this.phone = event.currentTarget.dataset.phone;
        this.$refs.whatsappLabel.textContent = `${this.book[this.phone].name} ${this.phone}`;
        this.pickTemplate();
        this.$refs.whatsappDialog.showModal();
    },

    pickTemplate() {
        const index = this.$refs.template.value;

        this.$refs.message.value = index === '' ? '' : this.book[this.phone].messages[index];
        this.updateLink();
    },

    updateLink() {
        const text = this.$refs.message.value;
        const query = text ? `?text=${encodeURIComponent(text)}` : '';

        this.$refs.whatsappLink.href = `https://wa.me/${this.phone.slice(1)}${query}`;
    },

    sendWhatsapp() {
        logWhatsapp(this.$root.dataset.whatsappUrl, this.phone, this.$refs.message.value);
        this.$refs.whatsappDialog.close();
    },

    openMeeting() { this.$refs.meetingDialog.showModal(); },

    closeDialog(event) { event.currentTarget.closest('dialog').close(); },
}));

/** Meeting page: copy the link, or share it on WhatsApp. */
Alpine.data('meetingShare', () => ({
    copied: false,

    async copy() {
        try {
            await navigator.clipboard.writeText(this.$root.dataset.link);
            this.copied = true;
        } catch {
            // No clipboard access (for example plain http): select the text instead.
            this.$refs.link.select();
        }
    },

    shared(event) {
        const { logUrl, phone, message } = event.currentTarget.dataset;

        if (logUrl) logWhatsapp(logUrl, phone, message);
    },

    get copyLabel() { return this.copied ? 'Copied' : 'Copy link'; },
}));
