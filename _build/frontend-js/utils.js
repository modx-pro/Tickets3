Tickets3.utils = {
        timer: function (diff) {
            const totalDays = Math.floor(diff / (60 * 60 * 24));
            const totalHours = Math.floor(diff / (60 * 60));
            const totalMinutes = Math.floor(diff / (60));
            const totalSeconds = Math.floor(diff);

            const days = totalDays;
            const hours = totalHours - totalDays * 24;
            const minutes = totalMinutes - totalHours * 60;
            const seconds = totalSeconds - totalMinutes * 60;

            const result = [];

            if (hours > 0) {
                result.push(hours ? this.addzero(hours) : '00');
            }
            result.push(minutes ? this.addzero(minutes) : '00');
            result.push(seconds ? this.addzero(seconds) : '00');

            return result.join(':');
        },

        addzero: function (n) {
            return (n < 10) ? '0' + n : n;
        },

        goto: function (id) {
            const element = id ? document.getElementById(id) : null;
            if (element) {
                element.scrollIntoView({behavior: 'smooth', block: 'start'});
            }
        }
    };
