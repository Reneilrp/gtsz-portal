import { render, waitFor, screen } from '@testing-library/react';
import { describe, it, expect, vi, beforeEach } from 'vitest';
import { AuthProvider, useAuth } from './AuthContext';
import authService from '../services/authService';

// Mock authService
vi.mock('../services/authService', () => ({
  default: {
    checkUser: vi.fn(),
    login: vi.fn(),
    logout: vi.fn(),
  }
}));

const TestComponent = () => {
    const { user, loading } = useAuth();
    if (loading) return <div>Loading...</div>;
    return <div>{user ? `Logged in as ${user.name}` : 'Not logged in'}</div>;
};

describe('AuthContext', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        localStorage.clear();
        // Spy on localStorage methods
        vi.spyOn(Storage.prototype, 'removeItem');
        vi.spyOn(Storage.prototype, 'getItem');
        vi.spyOn(Storage.prototype, 'setItem');
    });

    it('should call localStorage.removeItem if token check fails', async () => {
        // Setup a token in local storage
        localStorage.setItem('token', 'fake-token');

        // Mock checkUser to reject with an error
        authService.checkUser.mockRejectedValue(new Error('Invalid token'));

        render(
            <AuthProvider>
                <TestComponent />
            </AuthProvider>
        );

        await waitFor(() => {
            expect(authService.checkUser).toHaveBeenCalled();
        });

        // Verify that localStorage.removeItem was called with 'token'
        await waitFor(() => {
            expect(localStorage.removeItem).toHaveBeenCalledWith('token');
        });

        // After error, user should remain null
        const element = await screen.findByText('Not logged in');
        expect(element).toBeTruthy();
    });

    it('should set user if token check succeeds', async () => {
        // Setup a token in local storage
        localStorage.setItem('token', 'valid-token');

        // Mock checkUser to resolve with user data
        const mockUser = { id: 1, name: 'John Doe' };
        authService.checkUser.mockResolvedValue(mockUser);

        render(
            <AuthProvider>
                <TestComponent />
            </AuthProvider>
        );

        await waitFor(() => {
            expect(authService.checkUser).toHaveBeenCalled();
        });

        const element = await screen.findByText('Logged in as John Doe');
        expect(element).toBeTruthy();
    });
});
