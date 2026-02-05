import React from 'react';
import { useNavigate } from 'react-router-dom';
import { NoteStatus } from './SearchFilters';

export interface NoteDto {
    id: number;
    title: string;
    content: string;
    category: string;
    status: NoteStatus | 'new' | 'todo' | 'done';
    createdAt: string;
    updatedAt: string;
}

interface NoteItemProps {
    note: NoteDto;
    onDelete: (note: NoteDto) => void;
}

const NoteItem: React.FC<NoteItemProps> = ({ note, onDelete }) => {
    const navigate = useNavigate();

    const handleEdit = () => {
        navigate(`/notes/${note.id}/edit`);
    };

    const handleDelete = () => {
        if (window.confirm('Are you sure you want to delete this note?')) {
            onDelete(note);
        }
    };

    return (
        <div className="note-item">
            <div className="note-item-header">
                <h3>{note.title}</h3>
                <span className={`status status-${note.status}`}>{note.status}</span>
            </div>
            <div className="note-item-meta">
                <span className="category">{note.category}</span>
                <span className="date">
                    {new Date(note.createdAt).toLocaleString()}
                </span>
            </div>
            <p className="note-preview">
                {note.content.length > 120 ? note.content.slice(0, 120) + '…' : note.content}
            </p>
            <div className="note-item-actions">
                <button type="button" onClick={handleEdit}>
                    Edit
                </button>
                <button type="button" onClick={handleDelete}>
                    Delete
                </button>
            </div>
        </div>
    );
};

export default NoteItem;

