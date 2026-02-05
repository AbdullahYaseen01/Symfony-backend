import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import api from '../services/api';

const RegisterPage: React.FC = () => {
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [loading, setLoading] = useState(false);
    const [successMessage, setSuccessMessage] = useState<string | null>(null);
    const [errors, setErrors] = useState<string | null>(null);

    const handleSubmit = async (event: React.FormEvent) => {
        event.preventDefault();
        setLoading(true);
        setErrors(null);
        setSuccessMessage(null);

        try {
            const response = await api.post('/register', { email, password });
            setSuccessMessage(response.data.message ?? 'Registration successful. Check your email.');
            setEmail('');
            setPassword('');
        } catch (error: any) {
            if (error.response?.data?.errors) {
                setErrors('Validation failed. Please check your input.');
            } else if (error.response?.data?.error) {
                setErrors(error.response.data.error);
            } else {
                setErrors('An unexpected error occurred.');
            }
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="auth-page">
            <div className="auth-card">
                <h1>Create account</h1>
                {successMessage && <div className="alert alert-success">{successMessage}</div>}
                {errors && <div className="alert alert-error">{errors}</div>}
                <form onSubmit={handleSubmit}>
                    <label>
                        Email
                        <input
                            type="email"
                            value={email}
                            onChange={(e) => setEmail(e.target.value)}
                            placeholder="you@example.com"
                            required
                        />
                    </label>
                    <label>
                        Password
                        <input
                            type="password"
                            value={password}
                            onChange={(e) => setPassword(e.target.value)}
                            placeholder="At least 6 characters"
                            required
                            minLength={6}
                        />
                    </label>
                    <button type="submit" disabled={loading}>
                        {loading ? 'Creating account…' : 'Create account'}
                    </button>
                </form>
            </div>
            <p>
                Already have an account? <Link to="/login">Log in</Link>
            </p>
        </div>
    );
};

export default RegisterPage;

