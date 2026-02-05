import React from 'react';
import { BrowserRouter, Navigate, Route, Routes, useLocation } from 'react-router-dom';
import { AuthProvider, useAuth } from './auth/AuthContext';
import RegisterPage from './pages/Register';
import LoginPage from './pages/Login';
import VerifyEmailPage from './pages/VerifyEmail';
import DashboardPage from './pages/Dashboard';
import CreateNotePage from './pages/CreateNote';
import EditNotePage from './pages/EditNote';

const ProtectedRoute: React.FC<{ children: JSX.Element }> = ({ children }) => {
    const { isAuthenticated } = useAuth();

    if (!isAuthenticated) {
        return <Navigate to="/login" replace />;
    }

    return children;
};

const AppLayout: React.FC<{ children: React.ReactNode }> = ({ children }) => {
    const { pathname } = useLocation();
    const isApp = pathname.startsWith('/dashboard') || pathname.startsWith('/notes');
    const backdropClass = isApp ? 'app-backdrop app-backdrop--lighter' : 'app-backdrop';
    return (
        <>
            <div className={backdropClass} aria-hidden="true" />
            {children}
        </>
    );
};

const App: React.FC = () => {
    return (
        <AuthProvider>
            <BrowserRouter>
                <AppLayout>
                <Routes>
                    <Route path="/register" element={<RegisterPage />} />
                    <Route path="/login" element={<LoginPage />} />
                    <Route path="/verify/:token" element={<VerifyEmailPage />} />
                    <Route
                        path="/dashboard"
                        element={
                            <ProtectedRoute>
                                <DashboardPage />
                            </ProtectedRoute>
                        }
                    />
                    <Route
                        path="/notes/create"
                        element={
                            <ProtectedRoute>
                                <CreateNotePage />
                            </ProtectedRoute>
                        }
                    />
                    <Route
                        path="/notes/:id/edit"
                        element={
                            <ProtectedRoute>
                                <EditNotePage />
                            </ProtectedRoute>
                        }
                    />
                    <Route path="/" element={<Navigate to="/dashboard" replace />} />
                </Routes>
                </AppLayout>
            </BrowserRouter>
        </AuthProvider>
    );
};

export default App;

