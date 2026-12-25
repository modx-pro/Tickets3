Tickets.author = {
/**
         * Toggles subscription to an author.
         * @param {number|string} author - author id
         */
        subscribe: function (author) {
            if (author) {
                Tickets.post({action: 'author/subscribe', author: author}, function (response) {
                    if (response.success) {
                        Tickets.Message.success(response.message);
                    } else {
                        Tickets.Message.error(response.message);
                    }
                });
            }
        }
    };
