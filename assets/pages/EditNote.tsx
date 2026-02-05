import React, { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import api from '../services/api';
import { NoteStatus } from '../components/SearchFilters';
import { NoteDto } from '../components/NoteItem';

const EditNotePage: React.FC = () => {
    const { id } = useParams<{ id: string }>();
    const navigate = useNavigate();
    const [note, setNote] = useState<NoteDto | null>(null);
    const [title, setTitle] = useState<string>('');
    const [content, setContent] = useState<string>('');
    const [category, setCategory] = useState<string>('');
    const [status, setStatus] = useState<NoteStatus>('new');
    const [error, setError] = useState<string | null>(null);
    const [loading, setLoading] = useState<boolean>(true);
    const [saving, setSaving] = useState<boolean>(false);

    useEffect(() => {
        const loadNote = async () => {
            if (!id) {
                setError('Invalid note id');
                setLoading(false);
                return;
            }

            try {
                const response = await api.get<NoteDto>(`/notes/${id}`);
                setNote(response.data);
                setTitle(response.data.title);
                setContent(response.data.content);
                setCategory(response.data.category);
                setStatus(response.data.status as NoteStatus);
            } catch (err: any) {
                setError('Failed to load note.');
            } finally {
                setLoading(false);
            }
        };

        loadNote().catch(() => undefined);
    }, [id]);

    const handleSubmit = async (event: React.FormEvent) => {
        event.preventDefault();
        if (!id) {
            return;
        }

        setSaving(true);
        setError(null);

        try {
            await api.put(`/notes/${id}`, {
                title,
                content,
                category,
                status,
            });
            navigate('/dashboard', { replace: true });
        } catch (err: any) {
            if (err.response?.data?.errors) {
                setError('Validation failed. Please check your input.');
            } else if (err.response?.data?.error) {
                setError(err.response.data.error);
            } else {
                setError('Failed to update note.');
            }
        } finally {
            setSaving(false);
        }
    };

    if (loading) {
        return (
            <div className="note-form-page">
                <p className="auth-loading">Loading note…</p>
            </div>
        );
    }

    if (!note) {
        return (
            <div className="note-form-page">
                <p className="alert alert-error">Note not found.</p>
                <p><Link to="/dashboard">Back to notes</Link></p>
            </div>
        );
    }

    return (
        <div className="note-form-page">
            <p className="form-page-back">
                <Link to="/dashboard">← Back to notes</Link>
            </p>
            <h1>Edit note</h1>

            {error && <div className="alert alert-error">{error}</div>}

            <form onSubmit={handleSubmit}>
                <label>
                    Title
                    <input
                        type="text"
                        value={title}
                        onChange={(e) => setTitle(e.target.value)}
                        required
                    />
                </label>
                <label>
                    Content
                    <textarea
                        value={content}
                        onChange={(e) => setContent(e.target.value)}
                        required
                        rows={6}
                    />
                </label>
                <label>
                    Category
                    <input
                        type="text"
                        value={category}
                        onChange={(e) => setCategory(e.target.value)}
                        required
                    />
                </label>
                <label>
                    Status
                    <select value={status} onChange={(e) => setStatus(e.target.value as NoteStatus)}>
                        <option value="new">New</option>
                        <option value="todo">To do</option>
                        <option value="done">Done</option>
                    </select>
                </label>
                <button type="submit" disabled={saving}>
                    {saving ? 'Saving…' : 'Save changes'}
                </button>
            </form>
        </div>
    );
};

export default EditNotePage;

