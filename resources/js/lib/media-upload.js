import api from './api';
import { parseHttpError } from './http-error';

// Unggah file sementara ke POST /api/media/upload. type: banner | photo | gpx.
// Mengembalikan { filename, relative_path, url } dari backend; error dilempar sebagai Error(message).
export async function uploadMedia(file, type) {
    const body = new FormData();
    body.append('file', file);
    body.append('type', type);

    try {
        const response = await api.post('/api/media/upload', body);

        return response.data.data;
    } catch (error) {
        const { errors, message } = parseHttpError(error);

        throw new Error(errors.file ?? errors.type ?? message);
    }
}
