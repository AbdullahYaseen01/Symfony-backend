import React, { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import api from '../services/api';

const VerifyEmailPage: React.FC = () => {
    const { token } = useParams<{ token: string }>();
    const [message, setMessage] = useState<string | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        const verify = async () => {
            if (!token) {
                setError('Verification token is missing.');
                setLoading(false);
                return;
            }

            try {
                const response = await api.get(`/verify/${token}`);
                setMessage(response.data.message ?? 'Your account has been verified.');
            } catch (err: any) {
                if (err.response?.data?.error) {
                    setError(err.response.data.error);
                } else {
                    setError('An error occurred while verifying your account.');
                }
            } finally {
                setLoading(false);
            }
        };

        verify();
    }, [token]);

    return (
        <div className="auth-page">
            <div className="auth-card">
                <h1>Email verification</h1>
                {loading && <p className="auth-loading">Verifying your account…</p>}
                {!loading && message && <div className="alert alert-success">{message}</div>}
                {!loading && error && <div className="alert alert-error">{error}</div>}
                {!loading && (message || error) && (
                    <p style={{ marginTop: '1rem', marginBottom: 0 }}>
                        You can now <Link to="/login">log in</Link>.
                    </p>
                )}
            </div>
        </div>
    );
};

export default VerifyEmailPage;

