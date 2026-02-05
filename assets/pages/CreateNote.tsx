import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import api from '../services/api';
import { NoteStatus } from '../components/SearchFilters';

const CreateNotePage: React.FC = () => {
    const navigate = useNavigate();
    const [title, setTitle] = useState<string>('');
    const [content, setContent] = useState<string>('');
    const [category, setCategory] = useState<string>('');
    const [status, setStatus] = useState<NoteStatus>('new');
    const [error, setError] = useState<string | null>(null);
    const [loading, setLoading] = useState<boolean>(false);

    const handleSubmit = async (event: React.FormEvent) => {
        event.preventDefault();
        setError(null);
        setLoading(true);

        try {
            await api.post('/notes', {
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
                setError('Failed to create note.');
            }
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="note-form-page">
            <p className="form-page-back">
                <Link to="/dashboard">← Back to notes</Link>
            </p>
            <h1>New note</h1>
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
                <button type="submit" disabled={loading}>
                    {loading ? 'Saving…' : 'Save'}
                </button>
            </form>
        </div>
    );
};

export default CreateNotePage;

