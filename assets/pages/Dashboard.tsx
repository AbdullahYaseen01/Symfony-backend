import React, { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import api from '../services/api';
import { useAuth } from '../auth/AuthContext';
import SearchFilters, { NoteStatus } from '../components/SearchFilters';
import NoteList from '../components/NoteList';
import { NoteDto } from '../components/NoteItem';

const DashboardPage: React.FC = () => {
    const { user, logout } = useAuth();
    const navigate = useNavigate();
    const [notes, setNotes] = useState<NoteDto[]>([]);
    const [loading, setLoading] = useState<boolean>(true);
    const [error, setError] = useState<string | null>(null);
    const [search, setSearch] = useState<string>('');
    const [status, setStatus] = useState<NoteStatus>('');
    const [category, setCategory] = useState<string>('');

    const fetchNotes = async () => {
        setLoading(true);
        setError(null);

        try {
            const response = await api.get<NoteDto[]>('/notes', {
                params: {
                    search: search || undefined,
                    status: status || undefined,
                    category: category || undefined,
                },
            });
            setNotes(response.data);
        } catch (err: any) {
            setError('Failed to load notes.');
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchNotes().catch(() => undefined);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search, status, category]);

    const handleDelete = async (note: NoteDto) => {
        try {
            await api.delete(`/notes/${note.id}`);
            setNotes((prev) => prev.filter((n) => n.id !== note.id));
        } catch (err: any) {
            // optional: show toast
        }
    };

    const handleFiltersChange = (filters: { search: string; status: NoteStatus; category: string }) => {
        setSearch(filters.search);
        setStatus(filters.status);
        setCategory(filters.category);
    };

    const handleLogout = () => {
        logout();
        navigate('/login', { replace: true });
    };

    return (
        <div className="dashboard-page">
            <header className="dashboard-header">
                <h1>My Notes</h1>
                <div className="dashboard-header-actions">
                    <span className="user-email">{user?.email}</span>
                    <button type="button" onClick={handleLogout}>
                        Logout
                    </button>
                </div>
            </header>

            <div className="dashboard-toolbar">
                <SearchFilters
                    search={search}
                    status={status}
                    category={category}
                    onChange={handleFiltersChange}
                />
                <Link to="/notes/create" className="button-primary">
                    Create note
                </Link>
            </div>

            {loading && <p className="auth-loading">Loading notes…</p>}
            {error && <div className="alert alert-error">{error}</div>}
            {!loading && !error && <NoteList notes={notes} onDelete={handleDelete} />}
        </div>
    );
};

export default DashboardPage;

