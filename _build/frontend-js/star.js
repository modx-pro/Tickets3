Tickets3.Star = {

    comment: {
        /**
         * Toggles a star on a comment author.
         * @param {HTMLElement} link - the clicked star button
         * @param {HTMLElement|string|number} holder - star container, or legacy id
         * @param {number|string} [id] - comment id (legacy signature)
         */
        star: function (link, holder, id) {
            if (id === undefined) {
                id = holder;
            }
            Tickets3.post({action: 'comment/star', id: id}, function (response) {
                if (response.success) {
                    const stared = link.dataset.state !== 'stared';
                    link.dataset.state = stared ? 'stared' : 'unstared';
                    link.classList.toggle('star__button--stared', stared);
                    link.classList.toggle('star__button--unstared', !stared);
                } else {
                    Tickets3.Message.error(response.message);
                }
            });

            return true;
        }
    },
    ticket: {
        /**
         * Toggles a star on a ticket.
         * @param {HTMLElement} link - the clicked star button
         * @param {HTMLElement|string|number} holder - star container, or legacy id
         * @param {number|string} [id] - ticket id (legacy signature)
         */
        star: function (link, holder, id) {
            if (id === undefined) {
                id = holder;
                holder = link.closest ? link.closest('[data-star-target]') : null;
            }
            const count = holder ? holder.querySelector('[data-star-count]') : null;
            Tickets3.post({action: 'ticket/star', id: id}, function (response) {
                if (response.success) {
                    const stared = link.dataset.state !== 'stared';
                    link.dataset.state = stared ? 'stared' : 'unstared';
                    link.classList.toggle('star__button--stared', stared);
                    link.classList.toggle('star__button--unstared', !stared);
                    if (count) {
                        count.textContent = response.data.stars;
                    }
                } else {
                    Tickets3.Message.error(response.message);
                }
            });

            return true;
        }
    }
};
