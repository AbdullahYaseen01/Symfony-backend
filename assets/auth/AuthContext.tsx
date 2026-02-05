import React, { createContext, useContext, useEffect, useState } from 'react';
import api from '../services/api';

export interface AuthUser {
    id: number;
    email: string;
    roles: string[];
}

interface AuthContextValue {
    user: AuthUser | null;
    token: string | null;
    isAuthenticated: boolean;
    login: (token: string, user: AuthUser) => void;
    logout: () => void;
}

const AuthContext = createContext<AuthContextValue | undefined>(undefined);

export const AuthProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
    const [user, setUser] = useState<AuthUser | null>(null);
    const [token, setToken] = useState<string | null>(null);

    useEffect(() => {
        const storedToken = window.localStorage.getItem('auth_token');
        const storedUser = window.localStorage.getItem('auth_user');

        if (storedToken && storedUser) {
            setToken(storedToken);
            setUser(JSON.parse(storedUser));
            api.defaults.headers.common.Authorization = `Bearer ${storedToken}`;
        }
    }, []);

    const login = (newToken: string, newUser: AuthUser) => {
        setToken(newToken);
        setUser(newUser);
        window.localStorage.setItem('auth_token', newToken);
        window.localStorage.setItem('auth_user', JSON.stringify(newUser));
        api.defaults.headers.common.Authorization = `Bearer ${newToken}`;
    };

    const logout = () => {
        setToken(null);
        setUser(null);
        window.localStorage.removeItem('auth_token');
        window.localStorage.removeItem('auth_user');
        delete api.defaults.headers.common.Authorization;
    };

    const value: AuthContextValue = {
        user,
        token,
        isAuthenticated: !!user && !!token,
        login,
        logout,
    };

    return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
};

export const useAuth = (): AuthContextValue => {
    const ctx = useContext(AuthContext);
    if (!ctx) {
        throw new Error('useAuth must be used within AuthProvider');
    }
    return ctx;
};

