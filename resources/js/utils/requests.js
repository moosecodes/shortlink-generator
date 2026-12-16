import { router } from '@inertiajs/vue3';

// Returns true when the link was deleted.
export const deleteShortlink = async (short_code) => {
    if (!confirm(`Delete /${short_code}? Its analytics will be deleted too.`)) {
        return false;
    }

    try {
        await axios.delete(`/api/link/delete/${short_code}`);
        return true;
    } catch (error) {
        console.error('Error deleting shortlink:', error);
        return false;
    }
};

export const toggleActivation = async (id, is_active) => {
    try {
        const route = is_active
            ? `/api/link/deactivate/${id}`
            : `/api/link/activate/${id}`;

        const response = await axios.patch(route);

        return response.data;

    } catch (error) {
        console.error('Error toggling activation:', error);
    }
};

export const fetchShortlinkByShortCode = async (shortCode) => {
    try {
        const response = await axios.post(`/api/link/details`, { id: shortCode });
        return response.data;
    } catch (error) {
        console.error('Error fetching shortlink:', error);
    }
};

export const fetchUserShortlinks = async () => {
    try {
        const response = await axios.get('/api/links/manage');

        return response.data;
    } catch (error) {
        console.error('Error fetching shortlinks:', error);
    }
};

export const navigateTo = (routeName) => {
    router.get(route(routeName));
};

export default { fetchUserShortlinks, navigateTo, deleteShortlink, toggleActivation, fetchShortlinkByShortCode };
