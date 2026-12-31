import api from './api';

export async function withSessionInfo(sessions) {
    return Promise.all(sessions.map(async (session) => {
        if (session.status !== 'ready') return session;

        try {
            const profile = await api.get(`/whatsapp-sessions/${session.id}/info`, undefined, { timeout: 45000 });
            return { ...session, profile };
        } catch {
            return session;
        }
    }));
}
