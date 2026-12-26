Tickets3.Vote = {

    comment: {
        /**
         * Votes for a comment. Holder is the [data-vote-target] element.
         * @param {HTMLElement} link - the clicked vote button
         * @param {HTMLElement|string|number} holder - vote container, or legacy id
         * @param {number|string} [id] - comment id (legacy signature)
         * @param {number} [value] - 1|-1 (legacy signature)
         */
        vote: function (link, holder, id, value) {
            if (value === undefined) {
                value = id;
                id = holder;
                holder = link.closest ? link.closest('[data-vote-target]') : null;
            }
            if (!holder || holder.classList.contains('vote--inactive')) {
                return false;
            }
            const rating = holder.querySelector('[data-vote-value]');
            Tickets3.post({action: 'comment/vote', id: id, value: value}, function (response) {
                if (response.success) {
                    link.classList.add('vote__button--voted');
                    holder.classList.remove('vote--active');
                    holder.classList.add('vote--inactive');
                    if (rating) {
                        rating.textContent = response.data.rating;
                        rating.setAttribute('title', response.data.title);
                        rating.classList.remove('vote__value--positive', 'vote__value--negative');
                        if (response.data.status == 1) {
                            rating.classList.add('vote__value--positive');
                        } else if (response.data.status == -1) {
                            rating.classList.add('vote__value--negative');
                        }
                    }
                } else {
                    Tickets3.Message.error(response.message);
                }
            });

            return true;
        }
    },
    ticket: {
        /**
         * Votes for a ticket. Holder is the [data-vote-target] element.
         * @param {HTMLElement} link - the clicked vote button
         * @param {HTMLElement|string|number} holder - vote container, or legacy id
         * @param {number|string} [id] - ticket id (legacy signature)
         * @param {number} [value] - 1|-1|0 (legacy signature)
         */
        vote: function (link, holder, id, value) {
            if (value === undefined) {
                value = id;
                id = holder;
                holder = link.closest ? link.closest('[data-vote-target]') : null;
            }
            if (!holder || holder.classList.contains('vote--inactive')) {
                return false;
            }
            Tickets3.post({action: 'ticket/vote', id: id, value: value}, function (response) {
                if (response.success) {
                    link.classList.add('vote__button--voted');
                    holder.classList.remove('vote--active');
                    holder.classList.add('vote--inactive');
                    let rating = holder.querySelector('[data-vote-value]');
                    if (!rating) {
                        // Active state renders the refrain button in
                        // place of the value; create the value span
                        // now (CSS shows it in the inactive state).
                        rating = document.createElement('span');
                        rating.className = 'vote__value';
                        rating.setAttribute('data-vote-value', '');
                        const refrain = holder.querySelector('.vote__button--refrain');
                        if (refrain) {
                            holder.insertBefore(rating, refrain);
                        } else {
                            holder.insertBefore(rating, link);
                        }
                    }
                    rating.textContent = response.data.rating;
                    rating.setAttribute('title', response.data.title);
                    rating.classList.remove('vote__value--positive', 'vote__value--negative');
                    if (response.data.status == 1) {
                        rating.classList.add('vote__value--positive');
                    } else if (response.data.status == -1) {
                        rating.classList.add('vote__value--negative');
                    }
                } else {
                    Tickets3.Message.error(response.message);
                }
            });

            return true;
        }
    }
};
