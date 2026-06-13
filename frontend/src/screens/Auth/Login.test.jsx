import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import { describe, it, expect, vi, beforeEach, afterEach, afterAll } from 'vitest';
import { cleanup } from '@testing-library/react';

import Login from './Login';
import { useAuth } from '../../contexts/AuthContext';
import { useNavigate } from 'react-router-dom';

// Mock the dependencies
vi.mock('../../contexts/AuthContext', () => ({
    useAuth: vi.fn(),
}));

vi.mock('react-router-dom', () => ({
    useNavigate: vi.fn(),
}));

describe('Login Component', () => {
    let mockLogin;
    let mockNavigate;

    beforeEach(() => {
        mockLogin = vi.fn();
        mockNavigate = vi.fn();

        useAuth.mockReturnValue({ login: mockLogin });
        useNavigate.mockReturnValue(mockNavigate);

        // Spy on console.error and window.alert
        vi.spyOn(console, 'error').mockImplementation(() => {});
        vi.spyOn(window, 'alert').mockImplementation(() => {});
    });

    afterEach(() => {
        vi.restoreAllMocks();
        cleanup();
    });

    it('renders login form correctly', () => {
        render(<Login />);
        expect(screen.getByPlaceholderText('Email')).toBeTruthy();
        expect(screen.getByPlaceholderText('Password')).toBeTruthy();
        expect(screen.getByRole('button', { name: /log in/i })).toBeTruthy();
    });

    it('handles successful login', async () => {
        mockLogin.mockResolvedValueOnce();

        render(<Login />);

        fireEvent.change(screen.getByPlaceholderText('Email'), { target: { value: 'test@example.com' } });
        fireEvent.change(screen.getByPlaceholderText('Password'), { target: { value: 'password123' } });
        fireEvent.click(screen.getByRole('button', { name: /log in/i }));

        await waitFor(() => {
            expect(mockLogin).toHaveBeenCalledWith({ email: 'test@example.com', password: 'password123' });
            expect(mockNavigate).toHaveBeenCalledWith('/');
        });
    });

    it('handles failed login and shows alert/console error', async () => {
        const error = new Error('Invalid credentials');
        mockLogin.mockRejectedValueOnce(error);

        render(<Login />);

        fireEvent.change(screen.getByPlaceholderText('Email'), { target: { value: 'wrong@example.com' } });
        fireEvent.change(screen.getByPlaceholderText('Password'), { target: { value: 'wrongpassword' } });
        fireEvent.click(screen.getByRole('button', { name: /log in/i }));

        await waitFor(() => {
            expect(mockLogin).toHaveBeenCalledWith({ email: 'wrong@example.com', password: 'wrongpassword' });
            expect(console.error).toHaveBeenCalledWith('Login failed', error);
            expect(window.alert).toHaveBeenCalledWith('Login failed');
            expect(mockNavigate).not.toHaveBeenCalled();
        });
    });
});
